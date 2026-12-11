using System;
using System.Collections.Generic;
using System.Collections.ObjectModel;
using System.Globalization;
using System.Linq;
using System.Threading.Tasks;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using MySqlConnector;
using TugasMisbahIlang.App.Models;
using TugasMisbahIlang.App.Services;

namespace TugasMisbahIlang.App.ViewModels;

public partial class MainViewModel : ViewModelBase
{
    private readonly DatabaseService _databaseService;
    private readonly ExportService _exportService;
    private readonly IFileSaveService? _fileSaveService;
    private List<MahasiswaInternship> _allItems = [];

    public ObservableCollection<MahasiswaInternship> FilteredItems { get; } = [];

    // --- Koneksi & Autentikasi Admin Jurusan ---
    [ObservableProperty]
    public partial string ConnectionString { get; set; } = DatabaseService.GetInitialConnectionString();

    [ObservableProperty]
    public partial string LoginIdentifier { get; set; } =
        Environment.GetEnvironmentVariable("SIMPKL_ADMIN_EMAIL")?.Trim() ?? string.Empty;

    [ObservableProperty]
    public partial string LoginPassword { get; set; } = string.Empty;

    [ObservableProperty]
    public partial string LoginErrorMessage { get; set; } = string.Empty;

    [ObservableProperty]
    public partial bool HasLoginError { get; set; }

    [ObservableProperty]
    public partial bool IsLoggedIn { get; set; }

    [ObservableProperty]
    public partial AdminUser? CurrentAdmin { get; set; }

    [ObservableProperty]
    public partial string AdminHeaderSubtitle { get; set; } = string.Empty;

    [ObservableProperty]
    public partial string JurusanBadgeText { get; set; } = string.Empty;

    // --- Data & Filter ---
    [ObservableProperty]
    public partial string SearchText { get; set; } = string.Empty;

    [ObservableProperty]
    public partial bool OnlyGraded { get; set; }

    [ObservableProperty]
    public partial bool IsLoading { get; set; }

    [ObservableProperty]
    public partial string StatusMessage { get; set; } = "Silakan login menggunakan akun Admin Jurusan.";

    [ObservableProperty]
    public partial bool IsError { get; set; }

    [ObservableProperty]
    public partial int TotalCount { get; set; }

    [ObservableProperty]
    public partial int DisplayedCount { get; set; }

    [ObservableProperty]
    public partial string AverageScore { get; set; } = "-";

    [ObservableProperty]
    public partial bool HasData { get; set; }

    [ObservableProperty]
    public partial bool ShowEmptyState { get; set; } = true;

    public MainViewModel()
        : this(new DatabaseService(), new ExportService(), null)
    {
    }

    public MainViewModel(
        DatabaseService databaseService,
        ExportService exportService,
        IFileSaveService? fileSaveService)
    {
        _databaseService = databaseService;
        _exportService = exportService;
        _fileSaveService = fileSaveService;
    }

    partial void OnSearchTextChanged(string value)
    {
        ApplyFilter();
    }

    partial void OnOnlyGradedChanged(bool value)
    {
        ApplyFilter();
    }

    partial void OnIsLoadingChanged(bool value)
    {
        UpdateCommandStates();
        ShowEmptyState = !value && DisplayedCount == 0;
    }

    partial void OnHasDataChanged(bool value)
    {
        UpdateCommandStates();
    }

    partial void OnIsLoggedInChanged(bool value)
    {
        UpdateCommandStates();
    }

    private bool CanLogin() => !IsLoading;
    private bool CanLoadData() => !IsLoading && IsLoggedIn && CurrentAdmin is not null;
    private bool CanExport() => !IsLoading && IsLoggedIn && HasData && _fileSaveService is not null;

    private void UpdateCommandStates()
    {
        LoginCommand.NotifyCanExecuteChanged();
        LoadDataCommand.NotifyCanExecuteChanged();
        ExportExcelCommand.NotifyCanExecuteChanged();
        ExportPdfCommand.NotifyCanExecuteChanged();
        LogoutCommand.NotifyCanExecuteChanged();
    }

    [RelayCommand(CanExecute = nameof(CanLogin))]
    private async Task LoginAsync()
    {
        HasLoginError = false;
        LoginErrorMessage = string.Empty;
        IsLoading = true;

        try
        {
            var result = await _databaseService.AuthenticateAdminJurusanAsync(
                LoginIdentifier,
                LoginPassword,
                ConnectionString);

            if (!result.Success || result.Admin is null)
            {
                LoginErrorMessage = result.ErrorMessage;
                HasLoginError = true;
                return;
            }

            CurrentAdmin = result.Admin;
            AdminHeaderSubtitle = $"{result.Admin.Name} ({result.Admin.Email}) — Database: simpkl";
            JurusanBadgeText = $"Jurusan {result.Admin.Jurusan}";
            LoginPassword = string.Empty;
            IsLoggedIn = true;
        }
        catch (MySqlException ex)
        {
            LoginErrorMessage = $"Gagal terhubung ke MySQL simpkl: {ex.Message}";
            HasLoginError = true;
            return;
        }
        catch (Exception ex)
        {
            LoginErrorMessage = $"Terjadi kesalahan saat login: {ex.Message}";
            HasLoginError = true;
            return;
        }
        finally
        {
            IsLoading = false;
        }

        await LoadDataAsync();
    }

    [RelayCommand(CanExecute = nameof(CanLoadData))]
    private async Task LoadDataAsync()
    {
        if (CurrentAdmin is null)
            return;

        IsLoading = true;
        IsError = false;
        StatusMessage = $"Memuat data nilai mahasiswa Jurusan {CurrentAdmin.Jurusan} dari database simpkl...";

        try
        {
            var data = await _databaseService.GetMahasiswaByJurusanAsync(
                CurrentAdmin.Jurusan,
                onlyGraded: false,
                connectionString: ConnectionString);

            _allItems = data;
            ApplyFilter();

            StatusMessage = _allItems.Count > 0
                ? $"Berhasil memuat {_allItems.Count} data mahasiswa Jurusan {CurrentAdmin.Jurusan} dari simpkl."
                : $"Belum ada data mahasiswa untuk Jurusan {CurrentAdmin.Jurusan} di database simpkl.";
        }
        catch (MySqlException ex)
        {
            _allItems = [];
            ApplyFilter();
            IsError = true;
            StatusMessage = $"Gagal mengambil data MySQL: {ex.Message}";
        }
        catch (Exception ex)
        {
            _allItems = [];
            ApplyFilter();
            IsError = true;
            StatusMessage = $"Terjadi kesalahan: {ex.Message}";
        }
        finally
        {
            IsLoading = false;
        }
    }

    [RelayCommand(CanExecute = nameof(CanExport))]
    private async Task ExportExcelAsync()
    {
        if (_fileSaveService is null || FilteredItems.Count == 0 || CurrentAdmin is null)
            return;

        IsLoading = true;
        IsError = false;

        try
        {
            var timestamp = DateTime.Now.ToString("yyyyMMdd_HHmm", CultureInfo.InvariantCulture);
            var jurusanCode = CurrentAdmin.Jurusan.ToUpperInvariant();
            var selection = await _fileSaveService.PickSaveFileAsync(
                title: $"Simpan Laporan Excel - Jurusan {jurusanCode}",
                suggestedFileName: $"Data_Nilai_PKL_{jurusanCode}_{timestamp}.xlsx",
                defaultExtension: "xlsx",
                fileTypeName: "Excel Workbook (*.xlsx)",
                patterns: ["*.xlsx"]);

            if (selection is null)
            {
                StatusMessage = "Export Excel dibatalkan.";
                return;
            }

            StatusMessage = "Sedang mengekspor data ke Excel (.xlsx)...";
            await using (selection.Stream)
            {
                await _exportService.ExportToExcelAsync(FilteredItems.ToList(), selection.Stream, CurrentAdmin);
            }

            StatusMessage = $"Berhasil export {FilteredItems.Count} data Jurusan {jurusanCode} ke Excel: {selection.DisplayPath}";
        }
        catch (Exception ex)
        {
            IsError = true;
            StatusMessage = $"Gagal export Excel: {ex.Message}";
        }
        finally
        {
            IsLoading = false;
        }
    }

    [RelayCommand(CanExecute = nameof(CanExport))]
    private async Task ExportPdfAsync()
    {
        if (_fileSaveService is null || FilteredItems.Count == 0 || CurrentAdmin is null)
            return;

        IsLoading = true;
        IsError = false;

        try
        {
            var timestamp = DateTime.Now.ToString("yyyyMMdd_HHmm", CultureInfo.InvariantCulture);
            var jurusanCode = CurrentAdmin.Jurusan.ToUpperInvariant();
            var selection = await _fileSaveService.PickSaveFileAsync(
                title: $"Simpan Laporan PDF - Jurusan {jurusanCode}",
                suggestedFileName: $"Data_Nilai_PKL_{jurusanCode}_{timestamp}.pdf",
                defaultExtension: "pdf",
                fileTypeName: "PDF Document (*.pdf)",
                patterns: ["*.pdf"]);

            if (selection is null)
            {
                StatusMessage = "Export PDF dibatalkan.";
                return;
            }

            StatusMessage = "Sedang mengekspor data ke PDF (.pdf)...";
            await using (selection.Stream)
            {
                await _exportService.ExportToPdfAsync(FilteredItems.ToList(), selection.Stream, CurrentAdmin);
            }

            StatusMessage = $"Berhasil export {FilteredItems.Count} data Jurusan {jurusanCode} ke PDF: {selection.DisplayPath}";
        }
        catch (Exception ex)
        {
            IsError = true;
            StatusMessage = $"Gagal export PDF: {ex.Message}";
        }
        finally
        {
            IsLoading = false;
        }
    }

    [RelayCommand]
    private void Logout()
    {
        IsLoggedIn = false;
        CurrentAdmin = null;
        AdminHeaderSubtitle = string.Empty;
        JurusanBadgeText = string.Empty;
        LoginPassword = string.Empty;
        LoginErrorMessage = string.Empty;
        HasLoginError = false;
        SearchText = string.Empty;
        OnlyGraded = false;
        _allItems = [];
        ApplyFilter();
        IsError = false;
        StatusMessage = "Anda telah keluar. Silakan login kembali sebagai Admin Jurusan.";
    }

    private void ApplyFilter()
    {
        var query = SearchText.Trim();
        IEnumerable<MahasiswaInternship> matched = _allItems;

        if (OnlyGraded)
        {
            matched = matched.Where(item => item.Nilai.HasValue);
        }

        if (!string.IsNullOrEmpty(query))
        {
            matched = matched.Where(item =>
                item.Nama.Contains(query, StringComparison.OrdinalIgnoreCase) ||
                item.Nim.Contains(query, StringComparison.OrdinalIgnoreCase) ||
                item.Grade.Contains(query, StringComparison.OrdinalIgnoreCase));
        }

        FilteredItems.Clear();
        var nomor = 1;
        foreach (var item in matched)
        {
            FilteredItems.Add(new MahasiswaInternship
            {
                No = nomor++,
                Nama = item.Nama,
                Nim = item.Nim,
                Jurusan = item.Jurusan,
                Prodi = item.Prodi,
                Nilai = item.Nilai,
                Grade = item.Grade
            });
        }

        TotalCount = _allItems.Count;
        DisplayedCount = FilteredItems.Count;
        HasData = DisplayedCount > 0;
        ShowEmptyState = !IsLoading && DisplayedCount == 0;

        var validScores = FilteredItems
            .Where(x => x.Nilai.HasValue)
            .Select(x => x.Nilai!.Value)
            .ToList();

        AverageScore = validScores.Count > 0
            ? validScores.Average().ToString("0.00", CultureInfo.InvariantCulture)
            : "-";
    }
}
