<?php

declare(strict_types=1);

namespace Icinga\Module\Topologybackground\ProvidedHook;

use Closure;
use Icinga\Module\Topology\Hook\V1\ExtensionHook;
use Icinga\Module\Topology\Hook\V1\Item;
use Icinga\Module\Topology\Hook\V1\Kind;
use Icinga\Module\Topology\Hook\V1\Readings;
use Icinga\Module\Topology\Hook\V1\Section;
use Icinga\Module\Topologybackground\Tests\BackgroundTest;
use ipl\I18n\Translation;
use ipl\Validator\BetweenValidator;
use ipl\Web\Url;

/**
 * A picture behind a plan, drawn by public/js/background.js. The topology module stores the picture and the settings
 * with the plan.
 *
 * @see BackgroundTest
 */
final class Background extends ExtensionHook
{
    use Translation;

    /** In percent */
    private const OPACITY = ['min' => 5, 'max' => 100];

    /** So pale that the states are easy to see on a white picture, also in the dark mode */
    private const DEFAULT_OPACITY = 30;

    /** In units of the plan */
    private const WIDTH = ['min' => 100, 'max' => 20000];

    /** Of its top left corner, in units of the plan */
    private const PLACE = ['min' => -20000, 'max' => 20000];

    /** @var Closure(string): Url */
    private readonly Closure $url;

    /**
     * @param ?Closure(string): Url $url Gives the address of the picture with an id, for the tests
     */
    public function __construct(?Closure $url = null)
    {
        $this->url = $url ?? fn(string $id): Url => Url::fromPath('topology/picture', ['id' => $id]);
        $this->translationDomain = 'topologybackground';
    }

    public function label(): string
    {
        return $this->translate('Background');
    }

    /**
     * @return list<string>
     */
    public function scripts(): array
    {
        return ['background.js'];
    }

    /**
     * @param list<Item> $items
     */
    public function decorate(array $items, Readings $readings): void
    {
        foreach ($items as $item) {
            if ($item->kind !== Kind::Plan || ! isset($item->settings['picture'])) {
                continue;
            }

            /**
             * @var array{
             *     picture: array{id: string, width: int, height: int},
             *     opacity?: string,
             *     width?: string,
             *     left?: string,
             *     top?: string
             * } $set
             */
            $set = $item->settings;
            // Only a width the user set has limits, a small picture keeps its own
            $width = isset($set['width'])
                ? self::within(self::WIDTH, (int) $set['width'])
                : (int) $set['picture']['width'];
            $item->content([
                'url'     => ($this->url)($set['picture']['id'])->getAbsoluteUrl(),
                'opacity' => self::within(self::OPACITY, (int) ($set['opacity'] ?? self::DEFAULT_OPACITY)) / 100,
                'x'       => self::within(self::PLACE, (int) ($set['left'] ?? 0)),
                'y'       => self::within(self::PLACE, (int) ($set['top'] ?? 0)),
                'width'   => $width,
                'height'  => $width * $set['picture']['height'] / $set['picture']['width']
            ]);
        }
    }

    public function fields(Section $section, Item $item): void
    {
        if ($item->kind !== Kind::Plan) {
            return;
        }

        $picture = $section->addPicture('picture', [], $item->settings);
        if ($picture === null) {
            return;
        }

        $section->add('number', 'opacity', [
            'label'       => $this->translate('Opacity in percent'),
            'placeholder' => self::DEFAULT_OPACITY,
            'value'       => $item->settings['opacity'] ?? null,
            ...self::OPACITY,
            'validators'  => [new BetweenValidator(self::OPACITY)]
        ]);
        $section->add('number', 'width', [
            'label'       => $this->translate('Width'),
            'description' => $this->translate('How wide the picture is on the plan, an element is about 170 wide'),
            'placeholder' => $picture['width'],
            'value'       => $item->settings['width'] ?? null,
            ...self::WIDTH,
            'validators'  => [new BetweenValidator(self::WIDTH)]
        ]);
        $section->add('number', 'left', [
            'label'       => $this->translate('Left'),
            'description' => $this->translate('Where the left edge of the picture is on the plan'),
            'placeholder' => 0,
            'value'       => $item->settings['left'] ?? null,
            ...self::PLACE,
            'validators'  => [new BetweenValidator(self::PLACE)]
        ]);
        $section->add('number', 'top', [
            'label'       => $this->translate('Top'),
            'description' => $this->translate('Where the top edge of the picture is on the plan'),
            'placeholder' => 0,
            'value'       => $item->settings['top'] ?? null,
            ...self::PLACE,
            'validators'  => [new BetweenValidator(self::PLACE)]
        ]);
    }

    /**
     * A stored number, kept in the range its field allows
     *
     * @param array{min: int, max: int} $range
     */
    private static function within(array $range, int $number): int
    {
        return max($range['min'], min($range['max'], $number));
    }
}
