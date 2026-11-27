using System;
using System.Diagnostics;
using System.IO;
using System.Text;

internal static class Program
{
    private static int Main()
    {
        Console.OutputEncoding = Encoding.UTF8;
        string folder = AppDomain.CurrentDomain.BaseDirectory;
        string runtime = Path.Combine(folder, "php");
        string application = Path.Combine(folder, "app");

        try
        {
            var start = new ProcessStartInfo
            {
                FileName = Path.Combine(runtime, "php.exe"),
                Arguments = "-c \"" + Path.Combine(runtime, "php.ini") + "\" -d \"extension_dir="
                    + Path.Combine(runtime, "ext") + "\" -d \"openssl.cafile="
                    + Path.Combine(runtime, "cacert.pem") + "\" desktop/start.php",
                WorkingDirectory = application,
                UseShellExecute = false
            };

            using (Process process = Process.Start(start))
            {
                process.WaitForExit();

                if (process.ExitCode != 0)
                    WaitBeforeClosing();
                return process.ExitCode;
            }
        }
        catch (Exception error)
        {
            Console.Error.WriteLine("Não foi possível abrir o aplicativo. Extraia todo o ZIP antes de executar.");
            Console.Error.WriteLine(error.Message);
            WaitBeforeClosing();
            return 1;
        }
    }

    private static void WaitBeforeClosing()
    {
        if (Console.IsInputRedirected)
            return;

        Console.WriteLine("Pressione Enter para fechar.");
        Console.ReadLine();
    }
}
