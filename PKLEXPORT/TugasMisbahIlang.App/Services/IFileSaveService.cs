using System.IO;
using System.Threading.Tasks;

namespace TugasMisbahIlang.App.Services;

public sealed record SaveFileSelection(string DisplayPath, Stream Stream);

public interface IFileSaveService
{
    Task<SaveFileSelection?> PickSaveFileAsync(
        string title,
        string suggestedFileName,
        string defaultExtension,
        string fileTypeName,
        string[] patterns);
}

