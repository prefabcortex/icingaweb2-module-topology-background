<?php

declare(strict_types=1);

namespace Icinga\Module\Topologybackground\Tests;

use Icinga\Module\Topology\Hook\V1\FixedReadings;
use Icinga\Module\Topology\Hook\V1\Item;
use Icinga\Module\Topology\Hook\V1\Kind;
use Icinga\Module\Topology\Hook\V1\PlainSection;
use Icinga\Module\Topologybackground\ProvidedHook\Background;
use ipl\Web\Url;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BackgroundTest extends TestCase
{
    private const PICTURE = ['id' => 'abc', 'width' => 1200, 'height' => 800];

    /**
     * @return array<string, array{array<string, string>, int}>
     */
    public static function values(): array
    {
        return [
            'nothing sent'    => [['opacity' => '', 'width' => '', 'left' => '', 'top' => ''], 0],
            'the limits'      => [['opacity' => '100', 'width' => '100', 'left' => '-20000', 'top' => '20000'], 0],
            'not to be seen'  => [['opacity' => '0', 'width' => '600'], 1],
            'both too big'    => [['opacity' => '101', 'width' => '20001'], 2],
            'too far away'    => [['left' => '-20001', 'top' => '20001'], 2]
        ];
    }

    public function testTheScriptGetsThePictureInItsSizeOnThePlan(): void
    {
        $plain = new Item(Kind::Plan, 1, 'Core', ['picture' => self::PICTURE]);
        $set = new Item(Kind::Plan, 2, 'Edge', [
            'picture' => self::PICTURE,
            'opacity' => '80',
            'width'   => '600',
            'left'    => '-50',
            'top'     => '70'
        ]);
        $none = new Item(Kind::Plan, 3, 'Office');

        $this->background()->decorate([$plain, $set, $none], new FixedReadings());

        self::assertEquals(
            ['url' => '/picture?id=abc', 'opacity' => 0.3, 'x' => 0, 'y' => 0, 'width' => 1200, 'height' => 800],
            $plain->added()['content']
        );
        self::assertEquals(
            ['url' => '/picture?id=abc', 'opacity' => 0.8, 'x' => -50, 'y' => 70, 'width' => 600, 'height' => 400],
            $set->added()['content']
        );
        self::assertNull($none->added()['content']);
    }

    public function testOnlyAPlanWithAPictureHasTheOtherFields(): void
    {
        $names = function (Item $item): array {
            $section = new PlainSection();
            $this->background()->fields($section, $item);

            return $section->names();
        };

        self::assertSame([], $names(new Item(Kind::Element, 1, 'web01', host: 'web01')));
        self::assertSame(['picture'], $names(new Item(Kind::Plan, 1, 'Core')));
        self::assertSame(
            ['picture', 'opacity', 'width', 'left', 'top'],
            $names(new Item(Kind::Plan, 1, 'Core', ['picture' => self::PICTURE]))
        );
    }

    /**
     * @param array<string, string> $sent
     */
    #[DataProvider('values')]
    public function testTheNumbersHaveLimits(array $sent, int $errors): void
    {
        $section = new PlainSection($sent);
        $this->background()->fields($section, new Item(Kind::Plan, 1, 'Core', ['picture' => self::PICTURE]));

        self::assertCount($errors, $section->errors());
    }

    private function background(): Background
    {
        return new Background(function (string $id): Url {
            $url = self::createStub(Url::class);
            $url->method('getAbsoluteUrl')->willReturn("/picture?id=$id");

            return $url;
        });
    }
}
