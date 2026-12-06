# Credits

Muntada ships a small number of third-party assets. They are listed here with
their licence so a self-hosted install can honour them.

## Reaction artwork

The six reaction images in `public/assets/reactions/` are from **Twemoji**
(https://github.com/jdecked/twemoji, the maintained fork of twitter/twemoji),
version 15.1.0, Copyright 2020 Twitter, Inc and other contributors, licensed
under the **Creative Commons Attribution 4.0 International** licence
(CC BY 4.0), https://creativecommons.org/licenses/by/4.0/.

The files are unmodified copies of the upstream SVGs:

| File | Upstream |
| --- | --- |
| `like.svg` | `1f44d.svg` |
| `love.svg` | `2764.svg` |
| `haha.svg` | `1f602.svg` |
| `wow.svg` | `1f62e.svg` |
| `sad.svg` | `1f622.svg` |
| `angry.svg` | `1f621.svg` |

They are served as static files, so every device draws the same artwork and the
interface never depends on the operating system's emoji font.

## Framework

Muntada is built on the Laravel framework, which is open-source software
licensed under the MIT licence (https://opensource.org/licenses/MIT).
