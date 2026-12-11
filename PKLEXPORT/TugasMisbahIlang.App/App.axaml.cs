using Avalonia;
using Avalonia.Controls.ApplicationLifetimes;
using Avalonia.Markup.Xaml;
using TugasMisbahIlang.App.Services;
using TugasMisbahIlang.App.ViewModels;
using TugasMisbahIlang.App.Views;

namespace TugasMisbahIlang.App;

public partial class App : Application
{
    public override void Initialize()
    {
        AvaloniaXamlLoader.Load(this);
    }

    public override void OnFrameworkInitializationCompleted()
    {
        if (ApplicationLifetime is IClassicDesktopStyleApplicationLifetime desktop)
        {
            var mainWindow = new MainWindow();
            var databaseService = new DatabaseService();
            var exportService = new ExportService();
            var fileSaveService = new WindowFileSaveService(mainWindow);

            mainWindow.DataContext = new MainViewModel(
                databaseService,
                exportService,
                fileSaveService);

            desktop.MainWindow = mainWindow;
        }

        base.OnFrameworkInitializationCompleted();
    }
}
