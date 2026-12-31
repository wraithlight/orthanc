<?php

class ItemsOnMapManager
{
  private const GOLD_WEIGHT = 1;
  private const ORB_WEIGHT = 1000;
  private const GRAIL_WEIGHT = 1000;
  private const WEIGHT_SWORD = 20;
  private const WEIGHT_SHIELD = 50;
  private const WEIGHT_ARMOR = 100;
  private const WEIGHT_BOW = 10;

  private const GOLD_PURE_PERCENTAGE_ON_MAP = 2;
  private const GOLD_CHEST_PERCENTAGE_ON_MAP = 2;
  private const NUMBER_OF_ORBS = 1;
  private const NUMBER_OF_GRAILS = 1;

  private $_itemsService;

  public function __construct()
  {
    $this->_itemsService = new ItemsService();
  }

  public function createItemsOnMap(
    array $tileCoordinates
  ): void {
    $numberOfTiles = count($tileCoordinates);

    $itemsInChests = [
      ...$this->getItemsInChest(),
    ];

    $chestGoldOnMap = $this->getGoldInChest(
      $this->getRandomElements(
        $this->getCountFromPercentage(self::GOLD_CHEST_PERCENTAGE_ON_MAP, $numberOfTiles),
        $tileCoordinates
      )
    );

    $pureGoldOnMap = $this->getGoldItemsOnMap(
      $this->getRandomElements(
        $this->getCountFromPercentage(self::GOLD_PURE_PERCENTAGE_ON_MAP, $numberOfTiles),
        $tileCoordinates
      )
    );

    $orb = $this->getOrbsOnMap(self::NUMBER_OF_ORBS, $tileCoordinates);
    $grail = $this->getGrailsOnMap(self::NUMBER_OF_GRAILS, $tileCoordinates);
    $chests = $this->getChestsOnMap($itemsInChests, $tileCoordinates);

    $this->_itemsService->setItemsOnMap(
      [
        ...$pureGoldOnMap,
        ...$chestGoldOnMap,
        ...$orb,
        ...$grail,
        ...$chests
      ]
    );
  }

  /**
   * @return Item[]
   */
  private function getOrbsOnMap(
    int $number,
    array $tileCoordinates
  ): array {
    $itemsOnMap = [];
    for ($i = 0; $i < $number; $i++) {
      $randomIndex = array_rand($tileCoordinates, 1);
      array_push(
        $itemsOnMap,
        createItem(
          PostGameActionResponsePayloadEndgameItemsItemKey::ItemOrb->value,
          PostGameActionResponsePayloadEndgameItemsItemIconName::ItemOrb->value,
          1,
          0,
          1 * self::ORB_WEIGHT,
          true,
          "Pick up Orb!",
          "You picked up the Orb! Run to the entrance!",
          "You see the Orb!",
          // 2,1
          $tileCoordinates[$randomIndex]["x"],
          $tileCoordinates[$randomIndex]["y"],
        )
      );
    }
    return $itemsOnMap;
  }

  /**
   * @return Item[]
   */
  private function getGrailsOnMap(
    int $number,
    array $tileCoordinates
  ): array {
    $itemsOnMap = [];
    for ($i = 0; $i < $number; $i++) {
      $randomIndex = array_rand($tileCoordinates, 1);
      array_push(
        $itemsOnMap,
        createItem(
          PostGameActionResponsePayloadEndgameItemsItemKey::ItemGrail->value,
          PostGameActionResponsePayloadEndgameItemsItemIconName::ItemGrail->value,
          1,
          0,
          1 * self::GRAIL_WEIGHT,
          true,
          "Pick up Grail!",
          "You picked up the Grail! Run to the entrance!",
          "You see the Grail!",
          // 3,1
          $tileCoordinates[$randomIndex]["x"],
          $tileCoordinates[$randomIndex]["y"],
        )
      );
    }
    return $itemsOnMap;
  }

  /**
   * @return Item[]
   */
  private function getChestsOnMap(
    array $itemsInChests,
    array $tileCoordinates
  ): array {
    $itemsOnMap = [];
    for ($i = 0; $i < count($itemsInChests); $i++) {
      $randomIndex = array_rand($tileCoordinates, 1);
      array_push(
        $itemsOnMap,
        createItem(
          $itemsInChests[$i]["key"],
          "item_chest",
          1,
          0,
          $itemsInChests[$i]["weight"],
          true,
          "Loot chest",
          $itemsInChests[$i]["pickedupLabel"],
          "You see a chest",
          $tileCoordinates[$randomIndex]["x"],
          $tileCoordinates[$randomIndex]["y"],
        )
      );
    }
    return $itemsOnMap;
  }

  /**
   * @return Item[]
   */
  private function getGoldItemsOnMap(
    array $locations
  ): array {
    $itemsOnMap = [];
    for ($i = 0; $i < count($locations); $i++) {
      $amount = roll_d150();
      array_push(
        $itemsOnMap,
        createItem(
          PostGameActionRequestPayloadVariant2::ItemGold->value,
          PostGameActionResponsePayloadMapStateItemContainsItemsItemIconName::ItemGold->value,
          $amount,
          $amount,
          $amount * self::GOLD_WEIGHT,
          true,
          "Pick up Gold ($amount)",
          "You picked up Gold ($amount)",
          "You see a pile of gold.",
          $locations[$i]["x"],
          $locations[$i]["y"],
        )
      );
    }
    return $itemsOnMap;
  }

  private function getGoldInChest(array $locations): array {
    $itemsOnMap = [];
    for ($i = 0; $i < count($locations); $i++) {
      $amount = roll_d150();
      array_push(
        $itemsOnMap,
        createItem(
          PostGameActionRequestPayloadVariant2::ItemChestGold->value,
          "item_chest",
          $amount,
          $amount,
          $amount * self::GOLD_WEIGHT,
          true,
          "Loot chest",
          "You picked up Gold ($amount) from the chest",
          "You see a chest",
          $locations[$i]["x"],
          $locations[$i]["y"],
        )
      );
    }
    return $itemsOnMap;
  }

  private function getItemsInChest(): array {
    return [
      [
        "key" => PostGameActionRequestPayloadVariant2::ItemChestSword->value,
        "weight" => self::WEIGHT_SWORD,
        "pickedupLabel" => "You picked up a sword from the chest."
      ],
      [
        "key" => PostGameActionRequestPayloadVariant2::ItemChestShield->value,
        "weight" => self::WEIGHT_SHIELD,
        "pickedupLabel" => "You picked up a shield from the chest."
      ],
      [
        "key" => PostGameActionRequestPayloadVariant2::ItemChestArmor->value,
        "weight" => self::WEIGHT_ARMOR,
        "pickedupLabel" => "You picked up an armor from the chest."
      ],
      [
        "key" => PostGameActionRequestPayloadVariant2::ItemChestBow->value,
        "weight" => self::WEIGHT_BOW,
        "pickedupLabel" => "You picked up a bow from the chest."
      ],
    ];
  }

  private function getRandomElements(
    int $numberOfElements,
    array $source
  ): array {
    $indices = array_rand($source, $numberOfElements);
    $result = [];
    foreach ($indices as $index) {
        $result[] = $source[$index];
    }

    return $result;
  }

  private function getCountFromPercentage(
    int $percentage,
    int $base
  ): int {
    return $base / 100 * $percentage;
  }

}
