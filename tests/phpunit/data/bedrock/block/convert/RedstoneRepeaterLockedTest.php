<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\data\bedrock\block\convert;

use PHPUnit\Framework\TestCase;
use pocketmine\block\RedstoneRepeater;
use pocketmine\block\VanillaBlocks;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\BlockStateNames as StateNames;
use pocketmine\data\bedrock\block\BlockStateStringValues as StringValues;
use pocketmine\data\bedrock\block\BlockTypeNames as Ids;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\world\format\io\GlobalBlockStateHandlers;

final class RedstoneRepeaterLockedTest extends TestCase{

	private static function poweredRepeaterState(?bool $locked) : BlockStateData{
		$states = [
			StateNames::MC_CARDINAL_DIRECTION => new StringTag(StringValues::MC_CARDINAL_DIRECTION_EAST),
			StateNames::REPEATER_DELAY => new IntTag(2),
		];
		if($locked !== null){
			$states[StateNames::LOCKED] = new ByteTag($locked ? 1 : 0);
		}
		return BlockStateData::current(Ids::POWERED_REPEATER, $states);
	}

	/**
	 * @phpstan-return \Generator<string, array{bool}, void, void>
	 */
	public static function lockedProvider() : \Generator{
		yield "unlocked" => [false];
		yield "locked" => [true];
	}

	/**
	 * @dataProvider lockedProvider
	 */
	public function testReadsEitherLockedValue(bool $locked) : void{
		$block = GlobalBlockStateHandlers::getDeserializer()->deserializeBlock(self::poweredRepeaterState($locked));

		self::assertInstanceOf(RedstoneRepeater::class, $block);
		self::assertTrue($block->isPowered());
		self::assertSame(3, $block->getDelay());
		self::assertTrue(
			GlobalBlockStateHandlers::getSerializer()->serializeBlock($block)->equals(self::poweredRepeaterState(false)),
			"A repeater read with locked=" . ($locked ? "true" : "false") . " should write back with only locked changed to false"
		);
	}

	public function testWritesUnlockedStateKnownToTheClient() : void{
		$repeater = VanillaBlocks::REDSTONE_REPEATER()->setPowered(true)->setFacing(Facing::NORTH)->setDelay(4);

		$data = GlobalBlockStateHandlers::getSerializer()->serializeBlock($repeater);

		self::assertSame(Ids::POWERED_REPEATER, $data->getName());
		$locked = $data->getState(StateNames::LOCKED);
		self::assertInstanceOf(ByteTag::class, $locked);
		self::assertSame(0, $locked->getValue());
		self::assertNotNull(
			TypeConverter::getInstance()->getBlockTranslator()->getBlockStateDictionary()->lookupStateIdFromData($data),
			"The written repeater state should exist in the client's block palette"
		);
	}

	public function testUpgradesRepeaterSavedWithoutLocked() : void{
		$upgraded = GlobalBlockStateHandlers::getUpgrader()->getBlockStateUpgrader()->upgrade(self::poweredRepeaterState(null));

		self::assertSame(BlockStateData::CURRENT_VERSION, $upgraded->getVersion());
		$locked = $upgraded->getState(StateNames::LOCKED);
		self::assertInstanceOf(ByteTag::class, $locked);
		self::assertSame(0, $locked->getValue());

		$block = GlobalBlockStateHandlers::getDeserializer()->deserializeBlock($upgraded);
		self::assertInstanceOf(RedstoneRepeater::class, $block);
		self::assertSame(3, $block->getDelay());
	}
}
