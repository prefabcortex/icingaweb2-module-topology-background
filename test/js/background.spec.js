const { test, expect } = require('@playwright/test');
const { draw, element, picture, rendered } = require(process.env.TOPOLOGY + '/plan');

// What background.js draws, on the test page of the Topology module:
// ../icingaweb2-module-topology/frontend.sh --extension .

// Red, as an address with all in it: the page is a file, the canvas gives no pixels of a picture from elsewhere
const URL = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="50">'
  + '<path fill="#f00" d="M0 0H100V50H0Z"/></svg>');
const positions = { 'element:1': { x: 600, y: 200 } };
const content = { url: URL, opacity: 1, x: 0, y: 0, width: 1200, height: 600 };
const show = (page, more = {}) => draw(page, [element(1, { label: 'web01' })], {
  positions, contents: { topologybackground: { ...content, ...more } }
});

// The red, green, blue and alpha behind the plan at one of its points
const behind = (page, x, y) => page.evaluate(([x, y]) => {
  const canvas = cy.container().querySelector('.topology-layers');
  const ratio = canvas.width / cy.width();

  return [...canvas.getContext('2d').getImageData(
    Math.round((x * cy.zoom() + cy.pan().x) * ratio), Math.round((y * cy.zoom() + cy.pan().y) * ratio), 1, 1
  ).data];
}, [x, y]);

test('the picture shows once it has loaded, from the origin in the size the server says', async ({ page }) => {
  await show(page);

  await expect.poll(() => behind(page, 5, 5)).toEqual([255, 0, 0, 255]);
  expect(await behind(page, 1195, 595)).toEqual([255, 0, 0, 255]);
  expect(await behind(page, 1210, 595)).toEqual([0, 0, 0, 0]);
});

test('the picture is where the user put it, also left of and above the origin', async ({ page }) => {
  await show(page, { x: -300, y: 100 });

  await expect.poll(() => behind(page, -295, 105)).toEqual([255, 0, 0, 255]);
  expect(await behind(page, 895, 695)).toEqual([255, 0, 0, 255]);
  expect(await behind(page, 905, 695)).toEqual([0, 0, 0, 0]);
  expect(await behind(page, -295, 95)).toEqual([0, 0, 0, 0]);
  expect(await page.evaluate(() => -300 * cy.zoom() + cy.pan().x >= 0)).toBe(true);
});

test('the picture is as pale as the user wants', async ({ page }) => {
  await show(page, { opacity: 0.3 });

  await expect.poll(async () => (await behind(page, 5, 5))[3]).toBe(77);
});

test('the whole picture is visible and in the image to download', async ({ page }) => {
  await show(page);
  await expect.poll(async () => (await behind(page, 5, 5))[3]).toBe(255);

  expect(await page.evaluate(() => cy.pan().x >= 0 && 1200 * cy.zoom() + cy.pan().x <= cy.width())).toBe(true);
  // With the margin of 20, twice as big
  expect(await picture(page)).toMatchObject({ width: 2480, height: 1280 });
});

test('the picture is loaded once, however often the plan is drawn', async ({ page }) => {
  await page.addInitScript(() => {
    window.images = 0;
    window.Image = class extends Image {
      constructor() {
        super();
        window.images++;
      }
    };
  });
  await show(page);
  await expect.poll(async () => (await behind(page, 5, 5))[3]).toBe(255);
  await rendered(page);

  expect(await page.evaluate(() => window.images)).toBe(1);
});

test('a plan without a picture and one whose picture is broken are drawn', async ({ page }) => {
  const errors = [];
  page.on('console', message => message.type() === 'error' && errors.push(message.text()));
  await draw(page, [element(1, { label: 'web01' })], { positions });
  expect(await behind(page, 5, 5)).toEqual([0, 0, 0, 0]);

  await show(page, { url: 'data:image/png,broken' });
  await rendered(page);
  expect(await behind(page, 5, 5)).toEqual([0, 0, 0, 0]);
  expect(errors).toEqual([]);
});
