using Avalonia.Controls;
using Avalonia.Input;
using TugasMisbahIlang.App.ViewModels;

namespace TugasMisbahIlang.App.Views;

public partial class MainWindow : Window
{
    public MainWindow()
    {
        InitializeComponent();
        Opened += (_, _) => LoginIdentifierBox.Focus();
    }

    private async void OnLoginInputKeyDown(object? sender, KeyEventArgs e)
    {
        if (e.Key == Key.Enter && DataContext is MainViewModel vm && vm.LoginCommand.CanExecute(null))
        {
            e.Handled = true;
            await vm.LoginCommand.ExecuteAsync(null);
        }
    }
}
