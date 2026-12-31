<?php

class GameController
{
  private $_actionsManager;
  private $_chatManager;
  private $_hallOfFameManager;
  private $_itemsOnMapManager;
  private $_sessionManager;

  public function __construct()
  {
    $this->_actionsManager = new ActionsManager();
    $this->_chatManager = new ChatManager();
    $this->_hallOfFameManager = new HallOfFameManager();
    $this->_itemsOnMapManager = new ItemsOnMapManager();
    $this->_sessionManager = new SessionManager();
  }

  private const GOLD_WEIGHT = 1;

  public function startGame()
  {
    $this->_sessionManager->authenticate();

    $maze = new Maze();
    $stateService = new StateService();
    $levelService = new LevelService();
    $playerService = new PlayerService();
    $playerLocationService = new PlayerLocationService();
    $feedbackEventsService = new FeedbackEventsService();
    $userInteractionsService = new UserInteractionsService();

    $levelService->setCurrentAllXp(0);
    $levelService->setCurrentKillsXp(0);

    $maxSpellUnits = $levelService->getMaxSpellUnits();

    $location = $maze->getPlayerInitialLocation();

    $playerLocationService->setPlayerCurrentLocation($location["x"], $location["y"]);
    $playerLocationService->setPlayerInitialLocation($location["x"], $location["y"]);
    $playerLocationService->setPlayerPreviousLocation($location["x"], $location["y"]);

    $feedbackEventsService->startRound();
    $userInteractionsService->reset();
    // Modifiers
    $stateService->setCharacterSpellsOn([]);
    // Inventory
    $stateService->setEquipmentSword("NORMAL");
    $stateService->setEquipmentShield("NORMAL");
    $stateService->setEquipmentArmor("NORMAL");
    $stateService->setEquipmentBow("NORMAL");
    $stateService->setEquipmentArrows(0);
    $stateService->setHasOrb(false);
    $stateService->setHasGrail(false);
    // Stats
    $playerService->setCurrentHitsToMax();
    $stateService->setCharacterStatsMoney(0);
    $stateService->setCharacterStatsWeight(0);
    // Spells
    $playerService->setCurrentSpellUnits($maxSpellUnits);

    $stateService->setMapFull($maze->getFullMaze());
    $stateService->setStartTime(time());

    $walkableTiles = $maze->getWalkableTiles(); // TODO: move this to manager layer.
    $this->_itemsOnMapManager->createItemsOnMap($walkableTiles);

    $stateService->setPreviousGameState($this->getGameState());
    $this->sendBackState();
  }

  public function onAction(PostGameActionRequest $body)
  {
    $this->_sessionManager->authenticate();

    $playerLocationService = new PlayerLocationService();
    $feedbackEventsService = new FeedbackEventsService();

    $action = $body->action;
    $target = $body->payload ?? null;

    $feedbackEventsService->startRound();
    $location = $playerLocationService->getPlayerCurrentLocation();
    $tiles = $this->calculateTiles($location->coordX, $location->coordY);
    $possibleActions = $this->_actionsManager->getPossibleActions($tiles, $this->getGameState());
    $canDo = $this->_actionsManager->canDoAction($possibleActions, $action, $target);

    $canDo && $this->_actionsManager->handleAction($action, $target);
    $this->sendBackState();
  }

  private function sendBackState()
  {
    $maze = new Maze();
    $playerService = new PlayerService();
    $stateService = new StateService();
    $sessionService = new SessionService();
    $levelService = new LevelService();
    $playerLocationService = new PlayerLocationService();

    $location = $playerLocationService->getPlayerCurrentLocation();

    $tiles = $this->calculateTiles($location->coordX, $location->coordY);
    $isAtStartPoint = $playerLocationService->isAtInitialLocation();

    if ($isAtStartPoint) {
      $playerService->setCurrentHitsToMax();

      $money = $stateService->getCharacterStatsMoney();
      $weight = $stateService->getCharacterStatsMoney();

      $stateService->setCharacterStatsMoney(0);
      $stateService->setCharacterStatsWeight($weight - $money * self::GOLD_WEIGHT);

      $levelService->addXp($money);
      $spellUnits = $levelService->getMaxSpellUnits();
      $playerService->setCurrentSpellUnits($spellUnits);
    }

    $gameState = $this->getGameState();
    $previousGameState = $stateService->getPreviousGameState();

    $playerName = $sessionService->getPlayerName();
    if ($gameState === GameState::EndSuccess && $previousGameState !== GameState::EndSuccess) {
      $this->_hallOfFameManager->addUser(
        $this->_sessionManager->getSessionId(),
        $stateService->getStartTime()
      );
      $this->_chatManager->sendSystemMessage("All hail to $playerName who is just conquered the dungeon!"); 
    }

    $mapHeight = $maze->mazeHeight();
    $mapWidth = $maze->mazeWidth();

    // Update map state
    $map = $stateService->getMapFull();
    foreach ($tiles as $tile) {
      $y = $tile["y"];
      $x = $tile["x"];

      if (isset($map[$y][$x])) {
        $map[$y][$x]->visited = true;
      }
    }
    $stateService->setMapFull($map);
    $minimapState = [];

    for ($y = 0; $y < $mapHeight; $y++) {
      $minimapState[$y] = [];
      for ($x = 0; $x < $mapWidth; $x++) {
        $tile = $map[$y][$x];

        if (!$tile->visited) {
          $minimapState[$y][$x] = PostGameActionResponsePayloadMinimapStateItemItem::Unknown;
          continue;
        }

        if ($tile->tileChar === "%" || $tile->tileChar === ".") {
          $minimapState[$y][$x] = PostGameActionResponsePayloadMinimapStateItemItem::Empty;
        } else {
          $minimapState[$y][$x] = PostGameActionResponsePayloadMinimapStateItemItem::Wall;
        }
      }
    }

    $minimapState[$location->coordY][$location->coordX] = PostGameActionResponsePayloadMinimapStateItemItem::Player;
    $stateService->setPreviousGameState($gameState);

    $mapSize = min($mapHeight, $mapWidth);

    $mapSizeResult = PostGameActionResponsePayloadMapSize::withPayload($mapSize, $mapSize);

    $characterResult = PostGameActionResponsePayloadCharacter::withPayload(
      $stateService->getPlayerDexterity(),
      $stateService->getPlayerIntelligence(),
      $stateService->getPlayerStrength(),
      $stateService->getPlayerConstitution()
    );

    $equipmentResult = PostGameActionResponsePayloadEquipment::withPayload(
      PostGameActionResponsePayloadEquipmentArmor::from($stateService->getEquipmentArmor()),
      $stateService->getEquipmentArrows(),
      PostGameActionResponsePayloadEquipmentBow::from($stateService->getEquipmentBow()),
      PostGameActionResponsePayloadEquipmentShield::from($stateService->getEquipmentShield()),
      PostGameActionResponsePayloadEquipmentSword::from($stateService->getEquipmentSword())
    );

    $spellUnitsResult = PostGameActionResponsePayloadStatisticsSpellUnits::withPayload(
      $playerService->getCurrentSpellUnits(),
      $levelService->getMaxSpellUnits()
    );

    $statisticsResult = PostGameActionResponsePayloadStatistics::withPayload(
      $levelService->getCurrentXp(),
      $stateService->getCharacterStatsMoney(),
      $levelService->getXpForNextLevel(),
      $levelService->getLevel(),
      $spellUnitsResult,
      $stateService->getCharacterStatsWeight(),
      $levelService->getXpPercentageFromKills()
    );

    $eventsResult = array_map(function($event) {
      return PostGameActionResponsePayloadEventsItem::withPayload(
        PostGameActionResponsePayloadEventsItemKey::from($event->key),
        $event->label
      );
    }, $this->getEvents(($tiles)));

    $activeSpellsResult = array_map(function($spell) {
      return PostGameActionResponsePayloadActiveSpellsItem::withPayload(
        $spell->key,
        $spell->label,
        $spell->remaining
      );
    }, $stateService->getCharacterSpellsOn());

    $possibleActionsResult = array_map(function($action) {
      return PostGameActionResponsePayloadPossibleActionsItem::withPayload(
        PostGameActionResponsePayloadPossibleActionsItemKey::from($action['key']),
        $action['label'],
        $action['payload'] ?? ''
      );
    }, $this->_actionsManager->getPossibleActions($tiles, $gameState));

    $availableSpell1Result = PostGameActionResponsePayloadAvailableSpellsLevel1::withPayload(
      PostGameActionResponsePayloadAvailableSpellsLevel1Action::withPayload(
        PostGameActionResponsePayloadAvailableSpellsLevel1ActionKey::Cast,
        "b77cc1a0-91ec-4d64-bb6d-21717737ea3c"
      ),
      "Levitation",
    );

    $availableSpell2Result = PostGameActionResponsePayloadAvailableSpellsLevel2::withPayload(
      PostGameActionResponsePayloadAvailableSpellsLevel2Action::withPayload(
        PostGameActionResponsePayloadAvailableSpellsLevel2ActionKey::Cast,
        "9b3ea5f2-e43b-44d0-83f3-e2d97dfff065c"
      ),
      "Invisibility"
    );

    $availableSpell3Result = PostGameActionResponsePayloadAvailableSpellsLevel3::withPayload(
      PostGameActionResponsePayloadAvailableSpellsLevel3Action::withPayload(
        PostGameActionResponsePayloadAvailableSpellsLevel3ActionKey::Cast,
        "bdf61c73-d9e3-41e2-b05d-4433caf2e650"
      ),
      "Immortality"
    );

    $availableSpell4Result = PostGameActionResponsePayloadAvailableSpellsLevel4::withPayload(
      PostGameActionResponsePayloadAvailableSpellsLevel4Action::withPayload(
        PostGameActionResponsePayloadAvailableSpellsLevel4ActionKey::Cast,
        "a012e1e0-59ad-4f0c-b230-d911d91086cd"
      ),
      "Teleportation"
    );

    $availableSpellsResult = PostGameActionResponsePayloadAvailableSpells::withPayload(
      $availableSpell1Result,
      $availableSpell2Result,
      $availableSpell3Result,
      $availableSpell4Result
    );

    $mapStateResult = array_map(function ($m) {
      return PostGameActionResponsePayloadMapStateItem::withPayload(
        PostGameActionResponsePayloadMapStateItemBottom::from($m["bottom"]),
        $this->itemToItemDto($m["containsItems"]),
        PostGameActionResponsePayloadMapStateItemLeft::from($m["left"]),
        $this->mapOccupiedBy($m["occupiedBy"]),
        PostGameActionResponsePayloadMapStateItemRight::from($m["right"]),
        PostGameActionResponsePayloadMapStateItemTop::from($m["top"])
      );
    }, $tiles);

    $result = PostGameActionResponsePayload::withPayload(
      $activeSpellsResult,
      $availableSpellsResult,
      $characterResult,
      $this->getEndgameItems(),
      $equipmentResult,
      $eventsResult,
      $this->mapGameState($gameState),
      $playerService->getCurrentHits(),
      $mapSizeResult,
      $mapStateResult,
      $playerService->getMaxHits(),
      $minimapState,
      $playerName,
      $possibleActionsResult,
      $statisticsResult
    );
    echo json_encode(createSuccessResponse($result));
  }

  private function mapOccupiedBy($occupiedBy): PostGameActionResponsePayloadMapStateItemOccupiedBy | null {
    if (is_null($occupiedBy)) return null;
    return PostGameActionResponsePayloadMapStateItemOccupiedBy::withPayload(PostGameActionResponsePayloadMapStateItemOccupiedByKey::from($occupiedBy->key));
  }

  private function mapGameState(GameState $gameState): PostGameActionResponsePayloadGameState {
    if ($gameState === GameState::EndFail) return PostGameActionResponsePayloadGameState::GameEndFail;
    if ($gameState === GameState::EndSuccess) return PostGameActionResponsePayloadGameState::GameEndSuccess;
    return PostGameActionResponsePayloadGameState::GameRunning;
  }

  private function calculateTiles(
    $centerX,
    $centerY
  ): array {
    $radius = 3;
    $neighborCount = (int) floor($radius / 2);

    $maze = new Maze();

    $result = [];
    for ($y = -$neighborCount; $y <= $neighborCount; $y++) {
      for ($x = -$neighborCount; $x <= $neighborCount; $x++) {
        array_push($result, [
          "top" => $this->getBorderType($maze->getTile($centerX + $x, $centerY + $y), $maze->getTile($centerX + $x - 0, $centerY + $y - 1)),
          "right" => $this->getBorderType($maze->getTile($centerX + $x, $centerY + $y), $maze->getTile($centerX + $x + 1, $centerY + $y - 0)),
          "bottom" => $this->getBorderType($maze->getTile($centerX + $x, $centerY + $y), $maze->getTile($centerX + $x - 0, $centerY + $y + 1)),
          "left" => $this->getBorderType($maze->getTile($centerX + $x, $centerY + $y), $maze->getTile($centerX + $x - 1, $centerY + $y - 0)),
          "occupiedBy" => ($x === 0 && $y === 0) ? (object) ["key" => PostGameActionResponsePayloadMapStateItemOccupiedByKey::Character->value] : $this->getNPCsOnTile($centerX + $x, $centerY + $y),
          "containsItems" => $this->getItemsOnTile($centerX + $x, $centerY + $y),
          "x" => $centerX + $x,
          "y" => $centerY + $y
        ]);
      }
    }
    return $result;
  }

  private function getEvents(
    array $tiles
  ): array {
    $feedbackEventsService = new FeedbackEventsService();
    $visibleItems = array_merge(
      ...array_filter(
        array_map(fn($m) => $m['containsItems'], $tiles),
        fn($items) => !empty($items)
      )
    );

    foreach ($visibleItems as $item) {
      $feedbackEventsService->addEvent(PostGameActionResponsePayloadEventsItemKey::ItemSee->value, $item->visibleLabel);
    }

    return $feedbackEventsService->getEvents();
  }

  private function getBorderType(
    $currentTile,
    $targetTile
  ): string {
    if ($currentTile === "#")
      return PostGameActionResponsePayloadMapStateItemBottom::TileOpen->value;
    if ($targetTile === "#")
      return PostGameActionResponsePayloadMapStateItemBottom::TileWall->value;
    if ($targetTile === "%")
      return PostGameActionResponsePayloadMapStateItemBottom::TileOpenOut->value;
    return PostGameActionResponsePayloadMapStateItemBottom::TileOpen->value;
  }

  /**
   * @return PostGameActionResponsePayloadMapStateItemContainsItemsItem[] $items
   */
  private function itemToItemDto(
    array $items
  ): array {
    return array_map(fn($m) => PostGameActionResponsePayloadMapStateItemContainsItemsItem::withPayload(
      $m->iconName,
      $m->id
    ), $items);
  }

  private function getNPCsOnTile($x, $y): ?NPC
  {
    // if ($x === 2 && $y === 1) {
    //   $manager = new NPCsOnMapManager();
    //   return $manager->getNPCsOnMap([])[0];
    // }
    return null;
  }

  private function getItemsOnTile($x, $y): array
  {
    // TODO: To make this work properly, tiles that are not visible should not be considered.
    $itemsService = new ItemsService();
    $itemsOnTile = $itemsService->getItemsOnTile($x, $y);

    return array_map(fn($m) => (object) [
      "id" => $m->id,
      "key" => $m->key,
      "iconName" => $m->iconName,
      "amount" => $m->amount,
      "wealth" => $m->wealth,
      "sumWeight" => $m->sumWeight,
      "canPickup" => $m->canPickup,
      "pickupLabel" => $m->pickupLabel,
      "pickedupLabel" => $m->pickedupLabel,
      "visibleLabel" => $m->visibleLabel,
    ], $itemsOnTile);
  }

  private function getGameState(): GameState
  {
    $playerService = new PlayerService();
    if ($playerService->isDead()) {
      return GameState::EndFail;
    }
    if ($this->areWinConditionsMet()) {
      return GameState::EndSuccess;
    }
    return GameState::Running;
  }

  private function areWinConditionsMet(): bool
  {
    $playerService = new PlayerService();
    $stateService = new StateService();
    $playerLocationService = new PlayerLocationService();

    $hasOrb = $stateService->getHasOrb();
    $hasGrail = $stateService->getHasGrail();

    $hasWinItems = $hasOrb && $hasGrail;
    $isAlive = $playerService->isAlive();
    $isAtStartPoint = $playerLocationService->isAtInitialLocation();

    return $hasWinItems && $isAlive && $isAtStartPoint;
  }

  /**
   * @return list<PostGameActionResponsePayloadEndgameItemsItem>
   */
  private function getEndgameItems(): array {
    $endgameItems = [];

    $stateService = new StateService();
    $hasOrb = $stateService->getHasOrb();
    $hasGrail = $stateService->getHasGrail();

    if ($hasOrb) {
      $orbItem = PostGameActionResponsePayloadEndgameItemsItem::withPayload(
        PostGameActionResponsePayloadEndgameItemsItemIconName::ItemOrb,
        PostGameActionResponsePayloadEndgameItemsItemKey::ItemOrb
      );
      array_push($endgameItems, $orbItem);
    }

    if ($hasGrail) {
      $grailItem = PostGameActionResponsePayloadEndgameItemsItem::withPayload(
        PostGameActionResponsePayloadEndgameItemsItemIconName::ItemGrail,
        PostGameActionResponsePayloadEndgameItemsItemKey::ItemGrail
      );
      array_push($endgameItems, $grailItem);
    }

    return $endgameItems;
  }

}
