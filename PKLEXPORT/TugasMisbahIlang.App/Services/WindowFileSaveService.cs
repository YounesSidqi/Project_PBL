using System.Threading.Tasks;
using Avalonia.Controls;
using Avalonia.Platform.Storage;

namespace TugasMisbahIlang.App.Services;

public sealed class WindowFileSaveService(Window ownerWindow) : IFileSaveService
{
    public async Task<SaveFileSelection?> PickSaveFileAsync(
        string title,
        string suggestedFileName,
        string defaultExtension,
        string fileTypeName,
        string[] patterns)
    {
        var storageProvider = ownerWindow.StorageProvider;
        if (!storageProvider.CanSave)
            return null;

        var file = await storageProvider.SaveFilePickerAsync(new FilePickerSaveOptions
        {
            Title = title,
            SuggestedFileName = suggestedFileName,
            DefaultExtension = defaultExtension,
            ShowOverwritePrompt = true,
            FileTypeChoices =
            [
                new FilePickerFileType(fileTypeName)
                {
                    Patterns = patterns
                }
            ]
        });

        if (file is null)
            return null;

        var stream = await file.OpenWriteAsync();
        var displayPath = file.TryGetLocalPath() ?? file.Name;
        return new SaveFileSelection(displayPath, stream);
    }
}

