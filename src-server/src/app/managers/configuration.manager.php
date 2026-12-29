<?php
class ConfigurationManager
{

  private $_versionService;
  private $_configurationService;

  public function __construct()
  {
    $this->_versionService = new VersionService();
    $this->_configurationService = new ConfigurationService();
  }

  public function getConfiguration(): GetConfigurationResponsePayload {
    $versionInfo = $this->_versionService->getVersion();
    $configuration = $this->_configurationService->getConfiguration();

    $featureStatesLoginScreenLanguageSwitchDefault = GetConfigurationResponsePayloadFeatureStatesLoginScreenLanguageSwitchDefault::withPayload(
      GetConfigurationResponsePayloadFeatureStatesLoginScreenLanguageSwitchDefaultType::from($configuration->featureStates['loginScreenLanguageSwitchDefault']['type']),
      $configuration->featureStates['loginScreenLanguageSwitchDefault']['value']
    );

    $featureStatesApplicationDefaultLanguageDefault = GetConfigurationResponsePayloadFeatureStatesApplicationDefaultLanguageDefault::withPayload(
      GetConfigurationResponsePayloadFeatureStatesApplicationDefaultLanguageDefaultType::from($configuration->featureStates['applicationDefaultLanguageDefault']['type']),
      GetConfigurationResponsePayloadFeatureStatesApplicationDefaultLanguageDefaultValue::from($configuration->featureStates['applicationDefaultLanguageDefault']['value'])
    );

    $featureStatesLoginScreenLanguageSwitchEnabled = GetConfigurationResponsePayloadFeatureStatesLoginScreenLanguageSwitchEnabled::withPayload(
      GetConfigurationResponsePayloadFeatureStatesLoginScreenLanguageSwitchEnabledType::from($configuration->featureStates['loginScreenLanguageSwitchEnabled']['type']),
      GetConfigurationResponsePayloadFeatureStatesLoginScreenLanguageSwitchEnabledValue::from($configuration->featureStates['loginScreenLanguageSwitchEnabled']['value'])
    );

    $featureStatesLoginScreenModeScreenDefault = GetConfigurationResponsePayloadFeatureStatesLoginScreenModeScreenDefault::withPayload(
      GetConfigurationResponsePayloadFeatureStatesLoginScreenModeScreenDefaultType::from($configuration->featureStates['loginScreenModeScreenDefault']['type']),
      $configuration->featureStates['loginScreenModeScreenDefault']['value']
    );

    $featureStatesLoginScreenModeScreenEnabled = GetConfigurationResponsePayloadFeatureStatesLoginScreenModeScreenEnabled::withPayload(
      GetConfigurationResponsePayloadFeatureStatesLoginScreenModeScreenEnabledType::from($configuration->featureStates['loginScreenModeScreenEnabled']['type']),
      GetConfigurationResponsePayloadFeatureStatesLoginScreenModeScreenEnabledValue::from($configuration->featureStates['loginScreenModeScreenEnabled']['value'])
    );

    $featureStatesResult = GetConfigurationResponsePayloadFeatureStates::withPayload(
      $featureStatesApplicationDefaultLanguageDefault,
      $featureStatesLoginScreenLanguageSwitchDefault,
      $featureStatesLoginScreenLanguageSwitchEnabled,
      $featureStatesLoginScreenModeScreenDefault,
      $featureStatesLoginScreenModeScreenEnabled
    );

    $result = GetConfigurationResponsePayload::withPayload(
      $configuration->availableLocales,
      $featureStatesResult,
      $versionInfo->version
    );

    return $result;
  }

}
