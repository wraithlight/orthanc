<?php

class ActionsManager
{

  private $_feedbackEventsService;
  private $_itemsService;
  private $_playerLocationService;
  private $_playerService;
  private $_stateService;
  private $_userInteractionsService;

  public function __construct()
  {
    $this->_feedbackEventsService = new FeedbackEventsService();
    $this->_itemsService = new ItemsService();
    $this->_playerLocationService = new PlayerLocationService();
    $this->_playerService = new PlayerService();
    $this->_stateService = new StateService();
    $this->_userInteractionsService = new UserInteractionsService();
  }

  public function handleAction(
    PostGameActionRequestAction $action,
    PostGameActionRequestPayloadVariant2|string|null $target
  ): void {
    switch ($action) {
      case PostGameActionRequestAction::Move: {
        $enum = PostGameActionRequestPayloadVariant2::tryFrom($target);
        $enum && $this->handleMovement($enum);
        break;
      }
      case PostGameActionRequestAction::Run: {
        $this->handleRun();
        break;
      }
      case PostGameActionRequestAction::Pickup: {
        $this->handlePickup($target);
        break;
      }
      case PostGameActionRequestAction::InitialInGame: {
        break;
      }
      default: {
        http_response_code(400);
        header(HeaderNames::ContentType->value . ': ' . ContentTypeValues::ApplicationJson->value);
        echo json_encode([
          'errorCode' => ErrorCode::ERROR_0001,
        ]);
      exit;
      }
    }
    if ($action !== PostGameActionRequestAction::Move) {
      $this->_userInteractionsService->incrementActions();
    }
  }

  public function getPossibleActions(
    $tiles,
    GameState $gameState
  ): array {
    $actions = [];
    if ($gameState !== GameState::Running) {
      return $actions;
    }
    $playerTile = $tiles[(int) floor(count($tiles) / 2)];
    $visibleNpcs = array_values(array_filter(array_map(fn($m) => $m['occupiedBy'], $tiles), fn($m) => isset($m) && $m->key !== PostGameActionResponsePayloadMapStateItemOccupiedByKey::Character->value));

    $canFight = count($visibleNpcs) === 1;
    $canRun = $canFight && $this->_playerLocationService->isPreviousAndCurrentSame();
    $canMove = count($visibleNpcs) === 0;
    $canCast = $this->_playerService->hasSpellUnits();
    $canPickup = !empty($playerTile["containsItems"]);
    $canRetire = $gameState === GameState::Running;

    $canMoveNorth = $playerTile["top"] === PostGameActionResponsePayloadMapStateItemTop::TileOpen->value;
    $canMoveEast = $playerTile["right"] === PostGameActionResponsePayloadMapStateItemRight::TileOpen->value;
    $canMoveSouth = $playerTile["bottom"] === PostGameActionResponsePayloadMapStateItemBottom::TileOpen->value;
    $canMoveWest = $playerTile["left"] === PostGameActionResponsePayloadMapStateItemLeft::TileOpen->value;

    // TODO: The NPCs cannot be next to each other!
    if (count($visibleNpcs) === 1) {
      $canMove = false;
      $canFight = true;
    }

    if ($canPickup) {
      foreach ($playerTile["containsItems"] as $item) {
        if ($item->canPickup) {
          array_push($actions, [
            "label" => $item->pickupLabel,
            "key" => PostGameActionResponsePayloadPossibleActionsItemKey::Pickup->value,
            "payload" => $item->id
          ]);
        }
      }
    }

    $canRun && array_push($actions, ["label" => "[R]un", "key" => PostGameActionResponsePayloadPossibleActionsItemKey::Run->value, "payload" => null]);
    $canFight && array_push($actions, ["label" => "[F]ight", "key" => PostGameActionResponsePayloadPossibleActionsItemKey::Fight->value, "payload" => null]);
    $canMove && $canMoveNorth && array_push($actions, ["label" => "[↑] North", "key" => PostGameActionResponsePayloadPossibleActionsItemKey::Move->value, "payload" => PostGameActionRequestPayloadVariant2::North->value]);
    $canMove && $canMoveEast && array_push($actions, ["label" => "[→] East", "key" => PostGameActionResponsePayloadPossibleActionsItemKey::Move->value, "payload" => PostGameActionRequestPayloadVariant2::East->value]);
    $canMove && $canMoveSouth && array_push($actions, ["label" => "[↓] South", "key" => PostGameActionResponsePayloadPossibleActionsItemKey::Move->value, "payload" => PostGameActionRequestPayloadVariant2::South->value]);
    $canMove && $canMoveWest && array_push($actions, ["label" => "[←] West", "key" => PostGameActionResponsePayloadPossibleActionsItemKey::Move->value, "payload" => PostGameActionRequestPayloadVariant2::West->value]);
    $canCast && array_push($actions, ["label" => "[C]ast a spell", "key" => PostGameActionResponsePayloadPossibleActionsItemKey::CastSpell->value, "payload" => null]);
    $canRetire && array_push($actions, ["label" => "[R]etire", "key" => PostGameActionResponsePayloadPossibleActionsItemKey::EventRetire->value, "payload" => null]);

    return $actions;
  }

  public function canDoAction(
    array $actionsArray,
    PostGameActionRequestAction $action,
    $target = null
  ): bool {
    foreach ($actionsArray as $element) {
      if ($element['key'] === $action->value) {
        if ($target === null) {
          return true;
        }
        if ($element['payload'] === $target) {
          return true;
        }
      }
    }
    return false;
  }

  private function handleMovement(PostGameActionRequestPayloadVariant2 $target): void
  {
    match ($target) {
      PostGameActionRequestPayloadVariant2::North => $this->_playerLocationService->movePlayerNorth(),
      PostGameActionRequestPayloadVariant2::South => $this->_playerLocationService->movePlayerSouth(),
      PostGameActionRequestPayloadVariant2::East => $this->_playerLocationService->movePlayerEast(),
      PostGameActionRequestPayloadVariant2::West => $this->_playerLocationService->movePlayerWest(),
    };
    $this->_userInteractionsService->incrementMoves();
  }

  private function handleRun(): void
  {
    $isFailed = rand(0, 1) == 1;
    if ($isFailed) {
      $this->_feedbackEventsService->addEvent(C_ACTION_RUN_FAIL_EVENT["key"], C_ACTION_RUN_FAIL_EVENT["label"]);
    } else {
      $this->_feedbackEventsService->addEvent(C_ACTION_RUN_SUCCESS_EVENT["key"], C_ACTION_RUN_SUCCESS_EVENT["label"]);
      $this->_playerLocationService->moveToPreviousPosition();
    }
  }

  private function handlePickup(string $target): void
  {
    $currentItem = $this->_itemsService->getItem($target);

    $currentWeight = $this->_stateService->getCharacterStatsWeight();
    $this->_stateService->setCharacterStatsWeight($currentWeight + $currentItem->sumWeight);
    $this->_itemsService->removeItemFromMap($target);
    $currentGold = $this->_stateService->getCharacterStatsMoney();
    $this->_stateService->setCharacterStatsMoney($currentGold + $currentItem->wealth);

    if ($currentItem->key === PostGameActionResponsePayloadEndgameItemsItemKey::ItemOrb->value) {
      $this->_stateService->setHasOrb(true);
    }
    if ($currentItem->key === PostGameActionResponsePayloadEndgameItemsItemKey::ItemGrail->value) {
      $this->_stateService->setHasGrail(true);
    }

    if ($currentItem->key === PostGameActionRequestPayloadVariant2::ItemChestSword->value) {
      $this->_stateService->setEquipmentSword("EPIC");
    }
    if ($currentItem->key === PostGameActionRequestPayloadVariant2::ItemChestShield->value) {
      $this->_stateService->setEquipmentShield("EPIC");
    }
    if ($currentItem->key === PostGameActionRequestPayloadVariant2::ItemChestArmor->value) {
      $this->_stateService->setEquipmentArmor("EPIC");
    }
    if ($currentItem->key === PostGameActionRequestPayloadVariant2::ItemChestBow->value) {
      $this->_stateService->setEquipmentBow("EPIC");
    }

    $this->_feedbackEventsService->addEvent(PostGameActionResponsePayloadEventsItemKey::ItemPickup->value, $currentItem->pickedupLabel);
  }
}
