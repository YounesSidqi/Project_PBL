using System;
using System.Collections.Generic;
using System.Globalization;
using System.Threading;
using System.Threading.Tasks;
using MySqlConnector;
using TugasMisbahIlang.App.Models;

namespace TugasMisbahIlang.App.Services;

public sealed record AdminAuthResult(bool Success, AdminUser? Admin, string ErrorMessage);

public sealed class DatabaseService
{
    public const string DefaultConnectionString =
        "Server=127.0.0.1;Port=3306;Database=simpkl;Uid=root;Pwd=;";

    public static string GetInitialConnectionString()
    {
        var fromEnv = Environment.GetEnvironmentVariable("SIMPKL_CONNECTION_STRING")
            ?? Environment.GetEnvironmentVariable("SIM_PKL_CONNECTION_STRING");
        return string.IsNullOrWhiteSpace(fromEnv) ? DefaultConnectionString : fromEnv.Trim();
    }

    public async Task<AdminAuthResult> AuthenticateAdminJurusanAsync(
        string emailOrIdentifier,
        string password,
        string? connectionString = null,
        CancellationToken cancellationToken = default)
    {
        var loginInput = emailOrIdentifier.Trim();
        if (string.IsNullOrWhiteSpace(loginInput) || string.IsNullOrEmpty(password))
        {
            return new AdminAuthResult(false, null, "Email/NIP dan password wajib diisi.");
        }

        var connStr = ResolveConnectionString(connectionString);

        const string query = """
            SELECT
                id,
                name,
                email,
                COALESCE(identifier, '') AS identifier,
                role,
                COALESCE(jurusan, '') AS jurusan,
                COALESCE(prodi, '') AS prodi,
                password
            FROM users
            WHERE LOWER(email) = LOWER(@login)
               OR identifier = @login
            LIMIT 1;
            """;

        await using var connection = new MySqlConnection(connStr);
        await connection.OpenAsync(cancellationToken);

        await using var command = new MySqlCommand(query, connection);
        command.Parameters.AddWithValue("@login", loginInput);

        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        if (!await reader.ReadAsync(cancellationToken))
        {
            return new AdminAuthResult(false, null, "Akun tidak ditemukan di database simpkl.");
        }

        var passwordHash = reader.IsDBNull(reader.GetOrdinal("password"))
            ? string.Empty
            : reader.GetString("password");

        if (!VerifyPassword(password, passwordHash))
        {
            return new AdminAuthResult(false, null, "Password yang dimasukkan salah.");
        }

        var role = reader.GetString("role").Trim();
        if (!string.Equals(role, "admin", StringComparison.OrdinalIgnoreCase))
        {
            return new AdminAuthResult(
                false,
                null,
                $"Akses ditolak. Akun Anda memiliki role '{role}'. Hanya Admin Jurusan yang dapat masuk.");
        }

        var jurusan = reader.GetString("jurusan").Trim();
        if (string.IsNullOrWhiteSpace(jurusan))
        {
            return new AdminAuthResult(
                false,
                null,
                "Akun admin ini belum memiliki data jurusan di database simpkl.");
        }

        var admin = new AdminUser
        {
            Id = reader.GetUInt64("id"),
            Name = reader.GetString("name").Trim(),
            Email = reader.GetString("email").Trim(),
            Identifier = reader.GetString("identifier").Trim(),
            Role = role,
            Jurusan = jurusan,
            Prodi = reader.GetString("prodi").Trim()
        };

        return new AdminAuthResult(true, admin, string.Empty);
    }

    public async Task<List<MahasiswaInternship>> GetMahasiswaByJurusanAsync(
        string jurusan,
        bool onlyGraded = false,
        string? connectionString = null,
        CancellationToken cancellationToken = default)
    {
        if (string.IsNullOrWhiteSpace(jurusan))
            return [];

        var connStr = ResolveConnectionString(connectionString);

        var query = """
            SELECT
                u.name AS Nama,
                COALESCE(NULLIF(TRIM(a.nim), ''), NULLIF(TRIM(u.identifier), ''), '-') AS Nim,
                COALESCE(NULLIF(TRIM(a.jurusan), ''), NULLIF(TRIM(u.jurusan), ''), '') AS Jurusan,
                COALESCE(NULLIF(TRIM(a.prodi), ''), NULLIF(TRIM(u.prodi), ''), '') AS Prodi,
                COALESCE(a.fuzzy_percentage, a.fuzzy_score_num, p.fuzzy_percentage, p.fuzzy_score_num) AS Nilai,
                COALESCE(NULLIF(TRIM(a.grade_akhir), ''), NULLIF(TRIM(p.grade_akhir), '')) AS Grade
            FROM users u
            LEFT JOIN pengajuan_magangs p ON p.mahasiswa_id = u.id
            LEFT JOIN arsip_nilai_magangs a ON a.pengajuan_magang_id = p.id
            WHERE u.role = 'mahasiswa'
              AND UPPER(COALESCE(NULLIF(TRIM(a.jurusan), ''), NULLIF(TRIM(u.jurusan), ''))) = UPPER(@jurusan)
            """
            + (onlyGraded
                ? "\n  AND COALESCE(a.fuzzy_percentage, a.fuzzy_score_num, p.fuzzy_percentage, p.fuzzy_score_num) IS NOT NULL"
                : string.Empty)
            + "\nORDER BY u.name ASC;";

        var results = new List<MahasiswaInternship>();

        await using var connection = new MySqlConnection(connStr);
        await connection.OpenAsync(cancellationToken);

        await using var command = new MySqlCommand(query, connection);
        command.Parameters.AddWithValue("@jurusan", jurusan.Trim());

        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        var namaOrdinal = reader.GetOrdinal("Nama");
        var nimOrdinal = reader.GetOrdinal("Nim");
        var jurusanOrdinal = reader.GetOrdinal("Jurusan");
        var prodiOrdinal = reader.GetOrdinal("Prodi");
        var nilaiOrdinal = reader.GetOrdinal("Nilai");
        var gradeOrdinal = reader.GetOrdinal("Grade");

        var nomor = 1;
        while (await reader.ReadAsync(cancellationToken))
        {
            var nama = ReadString(reader, namaOrdinal);
            var nim = ReadString(reader, nimOrdinal, "-");
            var mhsJurusan = ReadString(reader, jurusanOrdinal);
            var prodi = ReadString(reader, prodiOrdinal);

            decimal? nilai = null;
            if (!reader.IsDBNull(nilaiOrdinal))
            {
                var rawNilai = reader.GetValue(nilaiOrdinal);
                if (decimal.TryParse(
                        Convert.ToString(rawNilai, CultureInfo.InvariantCulture),
                        NumberStyles.Any,
                        CultureInfo.InvariantCulture,
                        out var parsedNilai))
                {
                    nilai = parsedNilai;
                }
            }

            var rawGrade = reader.IsDBNull(gradeOrdinal)
                ? null
                : Convert.ToString(reader.GetValue(gradeOrdinal), CultureInfo.InvariantCulture)?.Trim();

            var grade = string.IsNullOrWhiteSpace(rawGrade)
                ? MahasiswaInternship.HitungGrade(nilai)
                : rawGrade;

            results.Add(new MahasiswaInternship
            {
                No = nomor++,
                Nama = nama,
                Nim = nim,
                Jurusan = mhsJurusan,
                Prodi = prodi,
                Nilai = nilai,
                Grade = grade
            });
        }

        return results;
    }

    private static string ResolveConnectionString(string? connectionString) =>
        string.IsNullOrWhiteSpace(connectionString)
            ? GetInitialConnectionString()
            : connectionString.Trim();

    private static string ReadString(MySqlDataReader reader, int ordinal, string fallback = "")
    {
        if (reader.IsDBNull(ordinal))
            return fallback;

        var value = Convert.ToString(reader.GetValue(ordinal), CultureInfo.InvariantCulture)?.Trim();
        return string.IsNullOrWhiteSpace(value) ? fallback : value;
    }

    private static bool VerifyPassword(string plainPassword, string storedHash)
    {
        if (string.IsNullOrWhiteSpace(storedHash))
            return false;

        try
        {
            // Laravel menggunakan BCrypt ($2y$ / $2a$ / $2b$)
            if (storedHash.StartsWith("$2", StringComparison.Ordinal))
            {
                return BCrypt.Net.BCrypt.Verify(plainPassword, storedHash);
            }
        }
        catch
        {
            return false;
        }

        return string.Equals(plainPassword, storedHash, StringComparison.Ordinal);
    }
}
