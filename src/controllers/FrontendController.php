<?php

namespace onstuimig\FormieValidators\controllers;

use Craft;
use craft\web\Controller;
use craft\web\Response;
use onstuimig\FormieValidators\Plugin;
use verbb\formie\elements\Form;
use verbb\formie\Formie;
use verbb\formie\models\Settings as FormieSettings;
use yii\caching\TagDependency;

class FrontendController extends Controller
{
	protected array|bool|int $allowAnonymous = ['script'];

	public function beforeAction($action): bool
	{
		if (!parent::beforeAction($action)) {
			return false;
		}

		/** @var FormieSettings|null */
		$formieSettings = Formie::getInstance()->getSettings();
		$allowedOrigins = $formieSettings?->allowedOrigins ?? [];
		
		$request = Craft::$app->getRequest();
		$response = Craft::$app->getResponse();
	
		$response->headers->set('Access-Control-Allow-Headers', 'Content-Type, X-Requested-With');

		$requestOrigin = $request->getOrigin();

		
		if (!empty($requestOrigin) && !empty($allowedOrigins) && in_array($requestOrigin, $allowedOrigins)) {
			$response->headers->set('Access-Control-Allow-Origin', $requestOrigin);
			$this->enableCsrfValidation = false;
		}

		if ($request->isOptions && $request->headers->has('Access-Control-Request-Method')) {
			// it is CORS preflight request, respond with 200 OK without further processing
			$response->setStatusCode(200);

			$response->headers->set('Access-Control-Allow-Methods', 'GET, HEAD, OPTIONS');
			
			return true;
		}
		return true;
	}

	public function actionScript(string $formHandle)
	{
		$cacheKey = 'formie-validators-frontend-script-' . $formHandle;
		$js = Craft::$app->getCache()->get($cacheKey);

		if ($js === false) {
			$form = Formie::getInstance()->getForms()->getFormByHandle($formHandle);

			if (!$form) {
				throw new \yii\web\NotFoundHttpException('Form not found');
			}

			$js = '';

			$js .= $this->setJsVar('FormieValidatorsSettings', Plugin::getInstance()->getSettings());

			$validatorsJs = file_get_contents(Craft::getAlias('@onstuimig/FormieValidators/web/assets/frontend/dist/validators.js'));

			$js .= $validatorsJs . "\n";

			$validators = [];
			$extraValidatorFiles = [];

			$fields = $form->getFields();
			foreach ($fields as $field) {
				if (empty($field->formieValidators)) {
					continue;
				}

				foreach ($field->formieValidators as $validatorSelection) {
					$validatorHandle = $validatorSelection['value'];
					$validator = Plugin::getInstance()->validators->getValidatorByHandle($validatorHandle);

					if (!$validator) {
						continue;
					}

					$validatorJson = json_encode($validator);
					$validators[$validator->getHandle()] = $validatorJson;

					$extraJsFiles = $validator->getExtraJsFiles();
					if (!empty($extraJsFiles)) {
						$extraValidatorFiles = array_merge($extraValidatorFiles, $extraJsFiles);
					}
				}
			}
			$extraValidatorFiles = array_unique($extraValidatorFiles);

			foreach ($validators as $validatorHandle => $validatorJson) {
				$js .= "window.FormieValidators.push({$validatorJson});";
			}

			foreach ($extraValidatorFiles as $validatorFile) {
				$validatorFilePath = Craft::getAlias($validatorFile);
				if (!file_exists($validatorFilePath)) {
					continue;
				}

				$validatorJs = file_get_contents($validatorFilePath);
				$js .= $validatorJs . "\n";
			}

			Craft::$app->getCache()->set($cacheKey, $js, null, new TagDependency([
				'tags' => [
					'element::' . $form->getCanonicalId(),
					'element::' . Form::class,
				],
			]));
		}

		$this->response->format = Response::FORMAT_RAW;
		$this->response->getHeaders()->set('Content-Type', 'application/javascript; charset=UTF-8');
		$this->response->data = $js;

		return $this->response;
	}

	private function setJsVar(string $name, mixed $value): string
	{
		return sprintf('var %s = %s;', $name, \yii\helpers\Json::htmlEncode($value));
	}
}
