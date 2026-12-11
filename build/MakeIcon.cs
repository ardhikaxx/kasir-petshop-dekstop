using System;
using System.Drawing;
using System.Drawing.Drawing2D;
using System.Drawing.Imaging;
using System.IO;
using System.Runtime.InteropServices;

class IconGenerator
{
    static void Main(string[] args)
    {
        string pngPath = @"public\images\logo.png";
        if (!File.Exists(pngPath))
        {
            pngPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, @"..\public\images\logo.png");
        }

        if (!File.Exists(pngPath))
        {
            throw new FileNotFoundException("Logo source image not found at public\\images\\logo.png");
        }

        string outputIco = @"build\app.ico";
        string publicFavicon = @"public\favicon.ico";
        string outputPng = @"build\logo-preview.png";
        string outputWebIcon = @"public\images\logo-icon.png";

        for (int a = 0; a < args.Length; a++)
        {
            if (args[a].EndsWith(".png", StringComparison.OrdinalIgnoreCase) && File.Exists(args[a]))
            {
                pngPath = args[a];
            }
            else if (args[a].EndsWith(".ico", StringComparison.OrdinalIgnoreCase))
            {
                outputIco = args[a];
            }
        }

        using (Bitmap sourceBmp = new Bitmap(pngPath))
        using (Bitmap emblemBmp = ExtractCleanEmblem(sourceBmp))
        {
            Console.WriteLine(string.Format("Source image: {0}x{1}, Extracted crisp emblem: {2}x{3}",
                sourceBmp.Width, sourceBmp.Height, emblemBmp.Width, emblemBmp.Height));

            // Render high-res 1024x1024 master icon first for mipmap pyramid
            using (Bitmap master1024 = RenderMasterIcon(emblemBmp, 1024))
            {
                // Standard Windows 10/11 DPI-aware icon sizes
                int[] sizes = new int[] { 16, 20, 24, 32, 40, 48, 64, 96, 128, 256 };
                byte[][] entryData = new byte[sizes.Length][];

                for (int i = 0; i < sizes.Length; i++)
                {
                    int sz = sizes[i];
                    using (Bitmap scaled = DownsampleCrisp(master1024, sz))
                    {
                        if (sz <= 128)
                        {
                            entryData[i] = CreateDibIconData(scaled);
                        }
                        else
                        {
                            entryData[i] = CreatePngIconData(scaled);
                        }
                    }
                }

                // Save 512x512 preview PNG and 256x256 web emblem icon
                using (Bitmap preview512 = DownsampleCrisp(master1024, 512))
                {
                    preview512.Save(outputPng, ImageFormat.Png);
                    Console.WriteLine("Preview PNG saved: " + Path.GetFullPath(outputPng));
                }

                if (Directory.Exists(@"public\images"))
                {
                    using (Bitmap webIcon = DownsampleCrisp(master1024, 256))
                    {
                        webIcon.Save(outputWebIcon, ImageFormat.Png);
                        Console.WriteLine("Web emblem PNG saved: " + Path.GetFullPath(outputWebIcon));
                    }
                }

                WriteIcoFile(outputIco, sizes, entryData);
                Console.WriteLine("Application icon generated successfully at: " + Path.GetFullPath(outputIco));

                if (Directory.Exists("public"))
                {
                    WriteIcoFile(publicFavicon, sizes, entryData);
                    Console.WriteLine("Web favicon generated successfully at: " + Path.GetFullPath(publicFavicon));
                }
            }
        }
    }

    static Bitmap ExtractCleanEmblem(Bitmap src)
    {
        // Isolate the top emblem (A + dog + cat + stethoscope paw), removing the "Aurora - VETCARE -" wordmark below
        int w = src.Width;
        int h = src.Height;

        Bitmap cleaned = new Bitmap(w, h, PixelFormat.Format32bppArgb);
        using (Graphics g = Graphics.FromImage(cleaned))
        {
            g.Clear(Color.Transparent);
            g.DrawImage(src, new Rectangle(0, 0, w, h), new Rectangle(0, 0, w, h), GraphicsUnit.Pixel);
        }

        // Convert cream background to transparent & remove wordmark area cleanly
        int minX = w, minY = h, maxX = 0, maxY = 0;

        // Proportions based on 1254x1254 reference
        int leftTextCutoffY = (int)(h * 0.635f);   // ~796 on 1254px (clean gap above capital "A" of Aurora)
        int leftZoneMaxX = (int)(w * 0.365f);      // ~458 on 1254px
        int rightTextCutoffY = (int)(h * 0.674f);  // ~845 on 1254px (below stethoscope curve, above "urora")

        BitmapData bd = cleaned.LockBits(new Rectangle(0, 0, w, h), ImageLockMode.ReadWrite, PixelFormat.Format32bppArgb);
        int bytes = Math.Abs(bd.Stride) * h;
        byte[] rgba = new byte[bytes];
        Marshal.Copy(bd.Scan0, rgba, 0, bytes);

        for (int y = 0; y < h; y++)
        {
            int rowOffset = y * bd.Stride;
            for (int x = 0; x < w; x++)
            {
                int idx = rowOffset + (x * 4);
                byte b = rgba[idx];
                byte g = rgba[idx + 1];
                byte r = rgba[idx + 2];

                bool inWordmark = (x < leftZoneMaxX && y >= leftTextCutoffY) || (y >= rightTextCutoffY);
                if (inWordmark)
                {
                    rgba[idx] = 0;
                    rgba[idx + 1] = 0;
                    rgba[idx + 2] = 0;
                    rgba[idx + 3] = 0;
                    continue;
                }

                // Make pure/near-white background outside artwork transparent, keep white cat interior opaque!
                // Wait: keeping the cream background inside the squircle avoids haloing white cat fur
                if (r < 235 || g < 228 || b < 222)
                {
                    if (x < minX) minX = x;
                    if (y < minY) minY = y;
                    if (x > maxX) maxX = x;
                    if (y > maxY) maxY = y;
                }
            }
        }

        Marshal.Copy(rgba, 0, bd.Scan0, bytes);
        cleaned.UnlockBits(bd);

        if (maxX <= minX || maxY <= minY)
        {
            return cleaned;
        }

        // Crop tightly around the emblem into a centered square with slight padding
        int cw = maxX - minX + 1;
        int ch = maxY - minY + 1;
        int side = Math.Max(cw, ch);
        int pad = (int)(side * 0.04f);
        side += pad * 2;

        Bitmap squareEmblem = new Bitmap(side, side, PixelFormat.Format32bppArgb);
        using (Graphics g = Graphics.FromImage(squareEmblem))
        {
            g.Clear(Color.FromArgb(254, 253, 249)); // #FEFDF9
            g.SmoothingMode = SmoothingMode.AntiAlias;
            g.InterpolationMode = InterpolationMode.HighQualityBicubic;

            int destX = (side - cw) / 2;
            int destY = (side - ch) / 2;
            g.DrawImage(cleaned, new Rectangle(destX, destY, cw, ch), new Rectangle(minX, minY, cw, ch), GraphicsUnit.Pixel);
        }

        cleaned.Dispose();
        return squareEmblem;
    }

    static Bitmap RenderMasterIcon(Bitmap emblemBmp, int size)
    {
        Bitmap bmp = new Bitmap(size, size, PixelFormat.Format32bppArgb);
        using (Graphics g = Graphics.FromImage(bmp))
        {
            g.SmoothingMode = SmoothingMode.AntiAlias;
            g.InterpolationMode = InterpolationMode.HighQualityBicubic;
            g.PixelOffsetMode = PixelOffsetMode.Half;
            g.CompositingQuality = CompositingQuality.HighQuality;
            g.Clear(Color.Transparent);

            Color bgCream = Color.FromArgb(254, 253, 249); // #FEFDF9
            Color borderTerracotta = Color.FromArgb(145, 92, 77); // #915C4D

            float pad = size * 0.025f;
            float cornerRadius = size * 0.22f;
            RectangleF rect = new RectangleF(pad, pad, size - (pad * 2), size - (pad * 2));

            using (GraphicsPath bgPath = CreateRoundedRectanglePath(rect, cornerRadius))
            {
                using (SolidBrush brush = new SolidBrush(bgCream))
                {
                    g.FillPath(brush, bgPath);
                }

                g.SetClip(bgPath);
                float innerMargin = size * 0.07f;
                RectangleF destRect = new RectangleF(innerMargin, innerMargin, size - (innerMargin * 2), size - (innerMargin * 2));

                using (ImageAttributes ia = new ImageAttributes())
                {
                    ia.SetWrapMode(WrapMode.TileFlipXY);
                    g.DrawImage(
                        emblemBmp,
                        new PointF[] {
                            new PointF(destRect.Left, destRect.Top),
                            new PointF(destRect.Right, destRect.Top),
                            new PointF(destRect.Left, destRect.Bottom)
                        },
                        new RectangleF(0, 0, emblemBmp.Width, emblemBmp.Height),
                        GraphicsUnit.Pixel,
                        ia
                    );
                }
                g.ResetClip();

                using (Pen borderPen = new Pen(borderTerracotta, size * 0.045f))
                {
                    borderPen.Alignment = PenAlignment.Inset;
                    g.DrawPath(borderPen, bgPath);
                }
            }
        }
        return bmp;
    }

    static Bitmap DownsampleCrisp(Bitmap master, int targetSize)
    {
        if (master.Width == targetSize && master.Height == targetSize)
        {
            return new Bitmap(master);
        }

        // Progressive 2x halving avoids GDI+ single-step blur on large downscales
        Bitmap current = new Bitmap(master);
        while (current.Width / 2 >= targetSize && current.Width > targetSize)
        {
            int nextSize = Math.Max(targetSize, current.Width / 2);
            Bitmap next = ResizeStep(current, nextSize);
            current.Dispose();
            current = next;
        }

        if (current.Width != targetSize)
        {
            Bitmap finalBmp = ResizeStep(current, targetSize);
            current.Dispose();
            current = finalBmp;
        }

        // Apply subtle unsharp/contrast sharpening on small icon sizes (<= 96px) so lines stay crisp
        if (targetSize <= 96)
        {
            SharpenBitmap(current, targetSize <= 32 ? 0.45f : 0.30f);
        }

        return current;
    }

    static Bitmap ResizeStep(Bitmap src, int size)
    {
        Bitmap dest = new Bitmap(size, size, PixelFormat.Format32bppArgb);
        using (Graphics g = Graphics.FromImage(dest))
        {
            g.SmoothingMode = SmoothingMode.HighQuality;
            g.InterpolationMode = InterpolationMode.HighQualityBicubic;
            g.PixelOffsetMode = PixelOffsetMode.Half;
            g.CompositingQuality = CompositingQuality.HighQuality;
            g.Clear(Color.Transparent);

            using (ImageAttributes ia = new ImageAttributes())
            {
                ia.SetWrapMode(WrapMode.TileFlipXY);
                g.DrawImage(
                    src,
                    new Rectangle(0, 0, size, size),
                    0, 0, src.Width, src.Height,
                    GraphicsUnit.Pixel,
                    ia
                );
            }
        }
        return dest;
    }

    static void SharpenBitmap(Bitmap bmp, float strength)
    {
        int w = bmp.Width;
        int h = bmp.Height;

        Bitmap clone = new Bitmap(bmp);
        BitmapData srcData = clone.LockBits(new Rectangle(0, 0, w, h), ImageLockMode.ReadOnly, PixelFormat.Format32bppArgb);
        BitmapData dstData = bmp.LockBits(new Rectangle(0, 0, w, h), ImageLockMode.ReadWrite, PixelFormat.Format32bppArgb);

        int stride = srcData.Stride;
        byte[] srcBytes = new byte[stride * h];
        byte[] dstBytes = new byte[stride * h];
        Marshal.Copy(srcData.Scan0, srcBytes, 0, srcBytes.Length);
        Array.Copy(srcBytes, dstBytes, srcBytes.Length);

        for (int y = 1; y < h - 1; y++)
        {
            for (int x = 1; x < w - 1; x++)
            {
                int idx = y * stride + x * 4;
                if (srcBytes[idx + 3] < 40) continue; // don't sharpen transparent outer edge

                for (int c = 0; c < 3; c++)
                {
                    int center = srcBytes[idx + c];
                    int avg = (
                        srcBytes[(y - 1) * stride + x * 4 + c] +
                        srcBytes[(y + 1) * stride + x * 4 + c] +
                        srcBytes[y * stride + (x - 1) * 4 + c] +
                        srcBytes[y * stride + (x + 1) * 4 + c]
                    ) / 4;

                    int sharpened = (int)Math.Round(center + strength * (center - avg));
                    dstBytes[idx + c] = (byte)Math.Max(0, Math.Min(255, sharpened));
                }
            }
        }

        Marshal.Copy(dstBytes, 0, dstData.Scan0, dstBytes.Length);
        clone.UnlockBits(srcData);
        bmp.UnlockBits(dstData);
        clone.Dispose();
    }

    static void WriteIcoFile(string path, int[] sizes, byte[][] entryData)
    {
        using (FileStream fs = new FileStream(path, FileMode.Create))
        using (BinaryWriter bw = new BinaryWriter(fs))
        {
            bw.Write((short)0);
            bw.Write((short)1);
            bw.Write((short)sizes.Length);

            int offset = 6 + (16 * sizes.Length);
            for (int i = 0; i < sizes.Length; i++)
            {
                int sz = sizes[i];
                bw.Write((byte)(sz >= 256 ? 0 : sz));
                bw.Write((byte)(sz >= 256 ? 0 : sz));
                bw.Write((byte)0);
                bw.Write((byte)0);
                bw.Write((short)1);
                bw.Write((short)32);
                bw.Write((int)entryData[i].Length);
                bw.Write((int)offset);

                offset += entryData[i].Length;
            }

            for (int i = 0; i < sizes.Length; i++)
            {
                bw.Write(entryData[i]);
            }
        }
    }

    static byte[] CreateDibIconData(Bitmap bmp)
    {
        int width = bmp.Width;
        int height = bmp.Height;
        int xorStride = width * 4;
        int andStride = ((width + 31) / 32) * 4;
        int xorSize = xorStride * height;
        int andSize = andStride * height;
        int headerSize = 40;
        int totalSize = headerSize + xorSize + andSize;

        byte[] data = new byte[totalSize];
        using (MemoryStream ms = new MemoryStream(data))
        using (BinaryWriter bw = new BinaryWriter(ms))
        {
            bw.Write((uint)headerSize);
            bw.Write((int)width);
            bw.Write((int)(height * 2));
            bw.Write((ushort)1);
            bw.Write((ushort)32);
            bw.Write((uint)0);
            bw.Write((uint)(xorSize + andSize));
            bw.Write((int)0);
            bw.Write((int)0);
            bw.Write((uint)0);
            bw.Write((uint)0);

            for (int y = height - 1; y >= 0; y--)
            {
                for (int x = 0; x < width; x++)
                {
                    Color c = bmp.GetPixel(x, y);
                    bw.Write(c.B);
                    bw.Write(c.G);
                    bw.Write(c.R);
                    bw.Write(c.A);
                }
            }

            for (int y = height - 1; y >= 0; y--)
            {
                byte currentByte = 0;
                int bitCount = 0;
                int writtenBytes = 0;

                for (int x = 0; x < width; x++)
                {
                    Color c = bmp.GetPixel(x, y);
                    if (c.A == 0)
                    {
                        currentByte |= (byte)(0x80 >> bitCount);
                    }

                    bitCount++;
                    if (bitCount == 8)
                    {
                        bw.Write(currentByte);
                        writtenBytes++;
                        currentByte = 0;
                        bitCount = 0;
                    }
                }

                if (bitCount > 0)
                {
                    bw.Write(currentByte);
                    writtenBytes++;
                }

                while (writtenBytes % 4 != 0)
                {
                    bw.Write((byte)0);
                    writtenBytes++;
                }
            }
        }

        return data;
    }

    static byte[] CreatePngIconData(Bitmap bmp)
    {
        using (MemoryStream ms = new MemoryStream())
        {
            bmp.Save(ms, ImageFormat.Png);
            return ms.ToArray();
        }
    }

    static GraphicsPath CreateRoundedRectanglePath(RectangleF rect, float radius)
    {
        GraphicsPath path = new GraphicsPath();
        float d = radius * 2;
        path.AddArc(rect.X, rect.Y, d, d, 180, 90);
        path.AddArc(rect.Right - d, rect.Y, d, d, 270, 90);
        path.AddArc(rect.Right - d, rect.Bottom - d, d, d, 0, 90);
        path.AddArc(rect.X, rect.Bottom - d, d, d, 90, 90);
        path.CloseFigure();
        return path;
    }
}
