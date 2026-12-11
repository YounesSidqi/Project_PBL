using System;
using System.Collections.Generic;
using System.Globalization;
using System.IO;
using System.Linq;
using System.Threading;
using System.Threading.Tasks;
using ClosedXML.Excel;
using QuestPDF.Fluent;
using QuestPDF.Helpers;
using QuestPDF.Infrastructure;
using TugasMisbahIlang.App.Models;

namespace TugasMisbahIlang.App.Services;

public sealed class ExportService
{
    static ExportService()
    {
        QuestPDF.Settings.License = LicenseType.Community;
    }

    public Task ExportToExcelAsync(
        IEnumerable<MahasiswaInternship> items,
        Stream outputStream,
        AdminUser? admin = null,
        CancellationToken cancellationToken = default)
    {
        var list = items.ToList();
        var jurusanTitle = admin is not null && !string.IsNullOrWhiteSpace(admin.Jurusan)
            ? $" - JURUSAN {admin.Jurusan.ToUpperInvariant()}"
            : string.Empty;
        var adminSubtitle = admin is not null
            ? $"Jurusan: {admin.JurusanLabel}  |  Admin: {admin.Name}  |  Tanggal Export: {DateTime.Now:dd MMM yyyy HH:mm}"
            : $"Database: simpkl  |  Tanggal Export: {DateTime.Now:dd MMM yyyy HH:mm}";

        var sheetName = admin is not null && !string.IsNullOrWhiteSpace(admin.Jurusan)
            ? $"Nilai PKL {admin.Jurusan}"
            : "Data Nilai PKL";
        if (sheetName.Length > 31)
            sheetName = sheetName[..31];

        return Task.Run(() =>
        {
            cancellationToken.ThrowIfCancellationRequested();

            if (outputStream.CanSeek)
            {
                outputStream.SetLength(0);
                outputStream.Position = 0;
            }

            using var workbook = new XLWorkbook();
            var worksheet = workbook.Worksheets.Add(sheetName);

            // Judul laporan
            worksheet.Cell(1, 1).Value = $"LAPORAN DATA NILAI PKL MAHASISWA{jurusanTitle}";
            worksheet.Range(1, 1, 1, 5).Merge();
            worksheet.Cell(1, 1).Style.Font.Bold = true;
            worksheet.Cell(1, 1).Style.Font.FontSize = 14;
            worksheet.Cell(1, 1).Style.Font.FontColor = XLColor.FromHtml("#1E3A5F");
            worksheet.Cell(1, 1).Style.Alignment.Horizontal = XLAlignmentHorizontalValues.Center;

            worksheet.Cell(2, 1).Value = adminSubtitle;
            worksheet.Range(2, 1, 2, 5).Merge();
            worksheet.Cell(2, 1).Style.Font.Italic = true;
            worksheet.Cell(2, 1).Style.Font.FontSize = 10;
            worksheet.Cell(2, 1).Style.Font.FontColor = XLColor.FromHtml("#5A6B7C");
            worksheet.Cell(2, 1).Style.Alignment.Horizontal = XLAlignmentHorizontalValues.Center;

            // Header tabel
            const int headerRow = 4;
            string[] headers = ["No", "Nama", "NIM", "Nilai", "Grade"];
            for (var col = 0; col < headers.Length; col++)
            {
                var cell = worksheet.Cell(headerRow, col + 1);
                cell.Value = headers[col];
                cell.Style.Font.Bold = true;
                cell.Style.Font.FontColor = XLColor.White;
                cell.Style.Fill.BackgroundColor = XLColor.FromHtml("#1E3A5F");
                cell.Style.Alignment.Horizontal = col == 1
                    ? XLAlignmentHorizontalValues.Left
                    : XLAlignmentHorizontalValues.Center;
                cell.Style.Alignment.Vertical = XLAlignmentVerticalValues.Center;
                cell.Style.Border.OutsideBorder = XLBorderStyleValues.Thin;
                cell.Style.Border.OutsideBorderColor = XLColor.FromHtml("#1E3A5F");
            }
            worksheet.Row(headerRow).Height = 24;

            // Data rows
            var currentRow = headerRow + 1;
            for (var i = 0; i < list.Count; i++)
            {
                cancellationToken.ThrowIfCancellationRequested();

                var item = list[i];
                worksheet.Cell(currentRow, 1).Value = i + 1;
                worksheet.Cell(currentRow, 2).Value = item.Nama;
                worksheet.Cell(currentRow, 3).Value = item.Nim;

                if (item.Nilai.HasValue)
                {
                    worksheet.Cell(currentRow, 4).Value = item.Nilai.Value;
                    worksheet.Cell(currentRow, 4).Style.NumberFormat.Format = "0.##";
                }
                else
                {
                    worksheet.Cell(currentRow, 4).Value = "-";
                }

                worksheet.Cell(currentRow, 5).Value = item.Grade;

                var rowRange = worksheet.Range(currentRow, 1, currentRow, 5);
                if (i % 2 == 1)
                {
                    rowRange.Style.Fill.BackgroundColor = XLColor.FromHtml("#F4F7FA");
                }

                rowRange.Style.Border.OutsideBorder = XLBorderStyleValues.Thin;
                rowRange.Style.Border.InsideBorder = XLBorderStyleValues.Thin;
                rowRange.Style.Border.OutsideBorderColor = XLColor.FromHtml("#D0D7DE");
                rowRange.Style.Border.InsideBorderColor = XLColor.FromHtml("#D0D7DE");
                rowRange.Style.Alignment.Vertical = XLAlignmentVerticalValues.Center;

                worksheet.Cell(currentRow, 1).Style.Alignment.Horizontal = XLAlignmentHorizontalValues.Center;
                worksheet.Cell(currentRow, 2).Style.Alignment.Horizontal = XLAlignmentHorizontalValues.Left;
                worksheet.Cell(currentRow, 3).Style.Alignment.Horizontal = XLAlignmentHorizontalValues.Center;
                worksheet.Cell(currentRow, 4).Style.Alignment.Horizontal = XLAlignmentHorizontalValues.Center;
                worksheet.Cell(currentRow, 5).Style.Alignment.Horizontal = XLAlignmentHorizontalValues.Center;
                worksheet.Cell(currentRow, 5).Style.Font.Bold = true;

                currentRow++;
            }

            // Ringkasan
            var summaryRow = currentRow + 1;
            var nilaiValid = list.Where(x => x.Nilai.HasValue).Select(x => x.Nilai!.Value).ToList();
            var rataRata = nilaiValid.Count > 0
                ? nilaiValid.Average().ToString("0.00", CultureInfo.InvariantCulture)
                : "-";

            worksheet.Cell(summaryRow, 1).Value = $"Total Mahasiswa: {list.Count}   |   Sudah Dinilai: {nilaiValid.Count}   |   Rata-rata Nilai: {rataRata}";
            worksheet.Range(summaryRow, 1, summaryRow, 5).Merge();
            worksheet.Cell(summaryRow, 1).Style.Font.Bold = true;
            worksheet.Cell(summaryRow, 1).Style.Font.FontColor = XLColor.FromHtml("#1E3A5F");

            worksheet.Columns(1, 5).AdjustToContents();
            worksheet.Column(1).Width = Math.Max(worksheet.Column(1).Width, 6);
            worksheet.Column(2).Width = Math.Max(worksheet.Column(2).Width, 30);
            worksheet.Column(3).Width = Math.Max(worksheet.Column(3).Width, 18);
            worksheet.Column(4).Width = Math.Max(worksheet.Column(4).Width, 12);
            worksheet.Column(5).Width = Math.Max(worksheet.Column(5).Width, 10);

            workbook.SaveAs(outputStream);
            outputStream.Flush();
        }, cancellationToken);
    }

    public Task ExportToPdfAsync(
        IEnumerable<MahasiswaInternship> items,
        Stream outputStream,
        AdminUser? admin = null,
        CancellationToken cancellationToken = default)
    {
        var list = items.ToList();
        var jurusanTitle = admin is not null && !string.IsNullOrWhiteSpace(admin.Jurusan)
            ? $" - JURUSAN {admin.Jurusan.ToUpperInvariant()}"
            : string.Empty;
        var sourceInfo = admin is not null
            ? $"Jurusan: {admin.JurusanLabel}  |  Admin: {admin.Name}"
            : "Sumber Database: simpkl";

        return Task.Run(() =>
        {
            cancellationToken.ThrowIfCancellationRequested();

            if (outputStream.CanSeek)
            {
                outputStream.SetLength(0);
                outputStream.Position = 0;
            }

            var nilaiValid = list.Where(x => x.Nilai.HasValue).Select(x => x.Nilai!.Value).ToList();
            var rataRata = nilaiValid.Count > 0
                ? nilaiValid.Average().ToString("0.00", CultureInfo.InvariantCulture)
                : "-";

            var generatedAt = DateTime.Now.ToString("dd MMM yyyy HH:mm", CultureInfo.InvariantCulture);

            var document = Document.Create(container =>
            {
                container.Page(page =>
                {
                    page.Size(PageSizes.A4);
                    page.Margin(32);
                    page.PageColor(Colors.White);
                    page.DefaultTextStyle(x => x.FontSize(10).FontColor(Colors.Grey.Darken4));

                    page.Header().Column(col =>
                    {
                        col.Item().Text($"LAPORAN DATA NILAI PKL MAHASISWA{jurusanTitle}")
                            .FontSize(15)
                            .Bold()
                            .FontColor("#1E3A5F");

                        col.Item().PaddingTop(2).Row(row =>
                        {
                            row.RelativeItem().Text(sourceInfo)
                                .FontSize(9)
                                .FontColor(Colors.Grey.Darken1);

                            row.AutoItem().Text($"Dicetak: {generatedAt}")
                                .FontSize(9)
                                .FontColor(Colors.Grey.Darken1);
                        });

                        col.Item().PaddingTop(8).LineHorizontal(1.5f).LineColor("#1E3A5F");
                    });

                    page.Content().PaddingVertical(12).Column(col =>
                    {
                        col.Spacing(10);

                        col.Item().Table(table =>
                        {
                            table.ColumnsDefinition(columns =>
                            {
                                columns.ConstantColumn(36);
                                columns.RelativeColumn(3.6f);
                                columns.RelativeColumn(2.0f);
                                columns.RelativeColumn(1.1f);
                                columns.RelativeColumn(1.0f);
                            });

                            table.Header(header =>
                            {
                                static IContainer HeaderCellStyle(IContainer c) => c
                                    .Background("#1E3A5F")
                                    .PaddingVertical(7)
                                    .PaddingHorizontal(6)
                                    .AlignMiddle();

                                header.Cell().Element(HeaderCellStyle).AlignCenter().Text("No").Bold().FontColor(Colors.White);
                                header.Cell().Element(HeaderCellStyle).AlignLeft().Text("Nama").Bold().FontColor(Colors.White);
                                header.Cell().Element(HeaderCellStyle).AlignCenter().Text("NIM").Bold().FontColor(Colors.White);
                                header.Cell().Element(HeaderCellStyle).AlignCenter().Text("Nilai").Bold().FontColor(Colors.White);
                                header.Cell().Element(HeaderCellStyle).AlignCenter().Text("Grade").Bold().FontColor(Colors.White);
                            });

                            for (var i = 0; i < list.Count; i++)
                            {
                                var item = list[i];
                                var bgColor = i % 2 == 1 ? "#F4F7FA" : "#FFFFFF";

                                IContainer BodyCellStyle(IContainer c) => c
                                    .Background(bgColor)
                                    .BorderBottom(0.5f)
                                    .BorderColor("#D0D7DE")
                                    .PaddingVertical(6)
                                    .PaddingHorizontal(6)
                                    .AlignMiddle();

                                table.Cell().Element(BodyCellStyle).AlignCenter().Text((i + 1).ToString(CultureInfo.InvariantCulture));
                                table.Cell().Element(BodyCellStyle).AlignLeft().Text(item.Nama);
                                table.Cell().Element(BodyCellStyle).AlignCenter().Text(item.Nim);
                                table.Cell().Element(BodyCellStyle).AlignCenter().Text(item.NilaiDisplay);
                                table.Cell().Element(BodyCellStyle).AlignCenter().Text(item.Grade).Bold();
                            }
                        });

                        col.Item().PaddingTop(4).Background("#F4F7FA").Border(0.5f).BorderColor("#D0D7DE").Padding(8).Row(row =>
                        {
                            row.RelativeItem().Text($"Total Mahasiswa: {list.Count}  (Sudah Dinilai: {nilaiValid.Count})").Bold().FontColor("#1E3A5F");
                            row.AutoItem().Text($"Rata-rata Nilai: {rataRata}").Bold().FontColor("#1E3A5F");
                        });
                    });

                    page.Footer().AlignCenter().Text(text =>
                    {
                        text.Span("SIM PKL  •  Halaman ").FontSize(9).FontColor(Colors.Grey.Darken1);
                        text.CurrentPageNumber().FontSize(9).Bold().FontColor(Colors.Grey.Darken2);
                        text.Span(" dari ").FontSize(9).FontColor(Colors.Grey.Darken1);
                        text.TotalPages().FontSize(9).Bold().FontColor(Colors.Grey.Darken2);
                    });
                });
            });

            document.GeneratePdf(outputStream);
            outputStream.Flush();
        }, cancellationToken);
    }
}
