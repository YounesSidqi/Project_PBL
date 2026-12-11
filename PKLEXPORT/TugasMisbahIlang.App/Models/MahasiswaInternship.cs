using System.Globalization;

namespace TugasMisbahIlang.App.Models;

public sealed class MahasiswaInternship
{
    public int No { get; set; }
    public string Nama { get; set; } = string.Empty;
    public string Nim { get; set; } = string.Empty;
    public string Jurusan { get; set; } = string.Empty;
    public string Prodi { get; set; } = string.Empty;
    public decimal? Nilai { get; set; }
    public string Grade { get; set; } = "-";

    public string NilaiDisplay => Nilai.HasValue
        ? Nilai.Value.ToString("0.##", CultureInfo.InvariantCulture)
        : "-";

    public static string HitungGrade(decimal? nilai)
    {
        if (!nilai.HasValue)
            return "-";

        return nilai.Value switch
        {
            >= 85m => "A",
            >= 80m => "A-",
            >= 75m => "B+",
            >= 70m => "B",
            >= 65m => "B-",
            >= 60m => "C+",
            >= 55m => "C",
            >= 40m => "D",
            _ => "E"
        };
    }
}
