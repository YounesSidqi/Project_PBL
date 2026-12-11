namespace TugasMisbahIlang.App.Models;

public sealed class AdminUser
{
    public ulong Id { get; init; }
    public string Name { get; init; } = string.Empty;
    public string Email { get; init; } = string.Empty;
    public string Identifier { get; init; } = string.Empty;
    public string Role { get; init; } = string.Empty;
    public string Jurusan { get; init; } = string.Empty;
    public string Prodi { get; init; } = string.Empty;

    public string JurusanLabel => string.IsNullOrWhiteSpace(Prodi)
        ? $"Jurusan {Jurusan}"
        : $"{Jurusan} — {Prodi}";
}

