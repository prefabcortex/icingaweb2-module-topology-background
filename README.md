# Icinga Web Topology Background Module

> [!IMPORTANT]
> **This is an extension for the [Icinga Web Topology Module](https://github.com/prefabcortex/icingaweb2-module-topology).**
> It does nothing without it.
>
> Want all extensions at once? The [bundle](https://github.com/prefabcortex/icingaweb2-module-topology#bundle) has
> the Topology module and all its extensions in one download.

A picture behind a plan of the [Topology module](https://github.com/prefabcortex/icingaweb2-module-topology): the floor
plan of a server room, a photo of a rack or a map, with your hosts in their places.

![The edit mode: hosts on the floor plan of a server room, the settings of the picture on the right](doc/img/background.png)

All it does goes through the hook `Topology/V1/Extension` of the Topology module.

## Requirements

* PHP >= 8.2
* The Topology module >= 1.0.0, set up and enabled

## Installation

Put the module into the module directory of Icinga Web. Icinga Web takes the name of a module from its
directory, so it must be called `topologybackground`:

```
cd /usr/share/icingaweb2/modules
git clone https://github.com/prefabcortex/icingaweb2-module-topology-background.git topologybackground
icingacli module enable topologybackground
```

It has no database and no configuration. The Topology module stores the picture and the settings with the plan,
so they are copied with it and part of its snapshots. If this module is disabled, the plans are drawn without the
picture. Enable it again and it is back.

## Usage

Choose a picture in the edit mode, in the properties of the plan. Then drag your hosts to their places.

| Field | What it is |
| --- | --- |
| Picture | A PNG, JPEG, WebP or SVG with at most 2 MB and 10000 pixels a side |
| Remove the picture | Undo brings it back |
| Opacity in percent | From 5 to 100, 30 by default |
| Width | How wide the picture is on the plan, from 100 to 20000. By default as many as it has pixels, an element is about 170 wide |
| Left, Top | Where the top left corner of the picture is on the plan, from -20000 to 20000, 0 by default |

* The picture moves and zooms with the plan. It is also in dashlets and in the image to download.
* It cannot be dragged. Put it under a plan that is there with Left and Top.
* Who may see the plan sees the picture, nobody else.
* Undo and snapshots bring back an earlier picture.
* Set the width before you place the hosts. They do not move with it.
* The hosts have their places for one direction of the plan, right or down. In the other one, and after "Reset layout",
  the plan is laid out without regard to the picture.
* Give the picture a background of its own: black lines on nothing are hard to see in the dark mode.
* The file is stored as it is. A photo can have the place where it was taken in it, and who sees the plan can read that.

## Development

All tools run in Docker, no PHP or Node is needed on the host. They expect the Icinga code and the Topology
module next to this module, see `.github/icinga.sh`. Run them before each commit, GitHub runs the same:

```
./composer.sh install       # once
./phpstan.sh                # static analysis
./phpcs.sh                  # code style, ./phpcs.sh --fix fixes what can be fixed
./csfixer.sh                # what phpcs does not check, ./csfixer.sh --fix fixes it
./rector.sh                 # show what Rector would change, ./rector.sh --fix applies it
./phpunit.sh                # unit tests
./lint.sh                   # ESLint and TypeScript for public/js, ./lint.sh --fix
./frontend.sh               # tests of public/js with Playwright, on the test page of the Topology module
./translation.sh            # update the translations
./translation.sh --check    # fail if a translation is missing or outdated
```

`public/js/background.js` draws the picture, `library/Topologybackground/ProvidedHook/Background.php` is the hook with
the settings.

## About

Made by Dominic Blaß, https://www.prefabcortex.com. Not a part of Icinga.

## License

GPL-3.0-or-later, see [LICENSE](LICENSE).
