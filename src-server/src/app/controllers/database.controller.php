<?php

class DatabaseController
{

  private $_databaseManager;

  public function __construct()
  {
    $this->_databaseManager = new DatabaseManager();
  }

  public function deploy(
    PostDatabaseDeployRequest $body
  ): void {
    $databaseToken = getHeaderValue(HeaderNames::XOrthancRequestId->value, "");
    $validDatabaseTokens = explode(',', getenv('DATABASE_TOKENS'));
    if (!isGuid($databaseToken)) {
      echo json_encode(createFailResponse(ErrorCode::ERROR_0400_H, 'TOKEN_FORMAT'));
    }

    if (!in_array($databaseToken, $validDatabaseTokens)) {
      echo json_encode(createFailResponse(ErrorCode::ERROR_0403, 'TOKEN_INVALID'));
    }

    $result = $this->_databaseManager->deploy();
    echo json_encode(createSuccessResponse($result));
  }

  public function migrate(PostDatabaseMigrateRequest $body)
  {
    $result = $this->_databaseManager->migrate($body->targetVersion);
    echo json_encode(createSuccessResponse($result));
  }
}
