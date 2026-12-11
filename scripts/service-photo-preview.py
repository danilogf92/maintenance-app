"""Create a report preview; keep the verified original separately."""
import os
import sys
import warnings
from PIL import Image, ImageOps

Image.MAX_IMAGE_PIXELS = 25_000_000
warnings.simplefilter('error', Image.DecompressionBombWarning)
source, destination = sys.argv[1:3]
size = tuple(map(int, sys.argv[3:])) if len(sys.argv) == 5 else (1600, 1200)
with Image.open(source) as original:
    image = ImageOps.exif_transpose(original).convert('RGB')
    image.thumbnail(size)
    temporary = destination + '.part'
    for quality in [85, 70, 55, 40]:
        image.save(temporary, 'JPEG', quality=quality, optimize=True)
        if os.path.getsize(temporary) <= 1024 * 1024:
            os.replace(temporary, destination)
            break
        image.thumbnail((max(1, image.width * 3 // 4), max(1, image.height * 3 // 4)))
    else:
        os.unlink(temporary)
        raise ValueError('Preview exceeds size limit')
