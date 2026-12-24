/**
 * What the server says of the picture of a plan, see Background.php. Empty without one.
 *
 * @typedef {{url?: string, opacity: number, x: number, y: number, width: number, height: number}} Picture
 */

define(function () {

    "use strict";

    /** @param {TopologyExtension} topology */
    return function (topology) {
        // By their addresses. The plan loads every few seconds, the picture only once.
        /** @type {Map<string, HTMLImageElement>} */
        const images = new Map();

        /**
         * @param {string} url
         * @return {HTMLImageElement}
         */
        function load(url)
        {
            const known = images.get(url);
            if (known) {
                return known;
            }

            const image = new Image();
            image.src = url;
            images.set(url, image);

            return image;
        }

        topology.layer({
            area(content) {
                const { url, x, y, width, height } = /** @type {Picture} */ (content);

                return url ? { x, y, w: width, h: height } : null;
            },
            paint(ctx, { content, redraw }) {
                const { url, opacity, x, y, width, height } = /** @type {Picture} */ (content);
                if (! url) {
                    return;
                }

                const image = load(url);
                if (! image.complete) {
                    image.addEventListener('load', redraw);
                } else if (image.naturalWidth > 0) {
                    ctx.globalAlpha = opacity;
                    ctx.drawImage(image, x, y, width, height);
                }
            }
        });
    };
});
