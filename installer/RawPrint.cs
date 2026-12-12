using System;
using System.Drawing.Printing;
using System.IO;
using System.Runtime.InteropServices;
using System.Text;

namespace KasirPetShopPrint
{
    static class Program
    {
        [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)]
        public class DOCINFO
        {
            [MarshalAs(UnmanagedType.LPWStr)]
            public string pDocName;
            [MarshalAs(UnmanagedType.LPWStr)]
            public string pOutputFile;
            [MarshalAs(UnmanagedType.LPWStr)]
            public string pDataType;
        }

        [DllImport("winspool.drv", EntryPoint = "OpenPrinterW", SetLastError = true, CharSet = CharSet.Unicode)]
        private static extern bool OpenPrinter(string szPrinter, out IntPtr hPrinter, IntPtr pd);

        [DllImport("winspool.drv", SetLastError = true)]
        private static extern bool ClosePrinter(IntPtr hPrinter);

        [DllImport("winspool.drv", EntryPoint = "StartDocPrinterW", SetLastError = true, CharSet = CharSet.Unicode)]
        private static extern bool StartDocPrinter(IntPtr hPrinter, int level, [In] DOCINFO di);

        [DllImport("winspool.drv", SetLastError = true)]
        private static extern bool EndDocPrinter(IntPtr hPrinter);

        [DllImport("winspool.drv", SetLastError = true)]
        private static extern bool StartPagePrinter(IntPtr hPrinter);

        [DllImport("winspool.drv", SetLastError = true)]
        private static extern bool EndPagePrinter(IntPtr hPrinter);

        [DllImport("winspool.drv", SetLastError = true)]
        private static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, int dwCount, out int dwWritten);

        static int Main(string[] args)
        {
            Console.OutputEncoding = Encoding.UTF8;

            if (args.Length == 1 && args[0] == "--list")
            {
                foreach (string printer in PrinterSettings.InstalledPrinters)
                {
                    Console.WriteLine(printer);
                }
                return 0;
            }

            if (args.Length == 3 && args[0] == "--print")
            {
                string printerName = args[1];
                string filePath = args[2];

                if (!File.Exists(filePath))
                {
                    Console.Error.WriteLine("File payload thermal tidak ditemukan.");
                    return 2;
                }

                byte[] bytes = File.ReadAllBytes(filePath);
                string errorMessage;
                if (!SendBytesToPrinter(printerName, bytes, out errorMessage))
                {
                    Console.Error.WriteLine(errorMessage);
                    return 1;
                }

                return 0;
            }

            Console.Error.WriteLine("Usage: RawPrint.exe --list | --print <PrinterName> <FilePath>");
            return 1;
        }

        private static bool SendBytesToPrinter(string printerName, byte[] bytes, out string errorMessage)
        {
            errorMessage = null;
            IntPtr hPrinter = IntPtr.Zero;
            IntPtr pUnmanagedBytes = IntPtr.Zero;

            try
            {
                if (!OpenPrinter(printerName, out hPrinter, IntPtr.Zero))
                {
                    errorMessage = "Printer '" + printerName + "' tidak dapat dibuka (Win32 error " + Marshal.GetLastWin32Error() + ").";
                    return false;
                }

                DOCINFO di = new DOCINFO();
                di.pDocName = "Aurora Vetcare Receipt";
                di.pDataType = "RAW";

                if (!StartDocPrinter(hPrinter, 1, di))
                {
                    errorMessage = "Gagal memulai dokumen cetak (Win32 error " + Marshal.GetLastWin32Error() + ").";
                    return false;
                }

                try
                {
                    if (!StartPagePrinter(hPrinter))
                    {
                        errorMessage = "Gagal memulai halaman cetak (Win32 error " + Marshal.GetLastWin32Error() + ").";
                        return false;
                    }

                    try
                    {
                        pUnmanagedBytes = Marshal.AllocCoTaskMem(bytes.Length);
                        Marshal.Copy(bytes, 0, pUnmanagedBytes, bytes.Length);
                        int written = 0;
                        if (!WritePrinter(hPrinter, pUnmanagedBytes, bytes.Length, out written))
                        {
                            errorMessage = "Gagal menulis data ke printer (Win32 error " + Marshal.GetLastWin32Error() + ").";
                            return false;
                        }
                        return true;
                    }
                    finally
                    {
                        EndPagePrinter(hPrinter);
                    }
                }
                finally
                {
                    EndDocPrinter(hPrinter);
                }
            }
            finally
            {
                if (pUnmanagedBytes != IntPtr.Zero)
                {
                    Marshal.FreeCoTaskMem(pUnmanagedBytes);
                }
                if (hPrinter != IntPtr.Zero)
                {
                    ClosePrinter(hPrinter);
                }
            }
        }
    }
}
