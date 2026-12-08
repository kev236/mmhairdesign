FONTS ON YOUR OWN SERVER (privacy / AVG)
========================================

Put the font files of "Libre Baskerville" and "Raleway" in this folder.
The website finds them automatically and then stops loading fonts from
Google (no visitor data goes to Google any more).

1. Go to https://fonts.google.com/specimen/Libre+Baskerville -> "Get font" -> "Download all"
2. Go to https://fonts.google.com/specimen/Raleway -> "Get font" -> "Download all"
3. Unzip both and upload the .ttf files into this folder (assets/fonts/) with FileZilla:
   - Raleway: the files with "VariableFont" in the name
   - Libre Baskerville: the files with "VariableFont" in the name, or if there are none:
     LibreBaskerville-Regular.ttf, LibreBaskerville-Bold.ttf, LibreBaskerville-Italic.ttf
   Don't rename the files.

Check: Admin -> Dashboard shows "Fonts on your own server" with a tick.
