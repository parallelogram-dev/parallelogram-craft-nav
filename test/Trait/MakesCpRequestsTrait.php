<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Trait;

use Craft;
use craft\elements\User;
use craft\web\Request;
use craft\web\TemplateResponseBehavior;
use craft\web\View;
use PHPUnit\Framework\Assert;
use Throwable;
use yii\base\Exception;
use yii\base\InvalidValueException;
use yii\web\Response;

/**
 * For tests that run controller actions as signed-in control panel requests,
 * with CP templates and no CSRF check on the simulated form posts.
 *
 * Call {@see setUpCpRequest()} from setUp() and {@see tearDownCpRequest()} from tearDown().
 *
 * @internal
 */
trait MakesCpRequestsTrait
{
    private bool $csrfValidation = true;

    private string $templateMode = View::TEMPLATE_MODE_SITE;

    private static function request(): Request
    {
        $request = Craft::$app->getRequest();

        return $request instanceof Request ? $request : Assert::fail('The suite needs a web request.');
    }

    private static function view(): View
    {
        $view = Craft::$app->getView();

        return $view instanceof View ? $view : Assert::fail('The suite needs a web view.');
    }

    /**
     * Runs an action as a GET request.
     *
     * @param array<string, mixed> $params
     *
     * @throws Throwable
     */
    protected function get(string $route, array $params = []): Response
    {
        $response = Craft::$app->runAction($route, $params);

        return $response instanceof Response ? $response : throw new Exception('No response.');
    }

    /**
     * Posts a form to an action.
     *
     * @param array<string, mixed> $body
     *
     * @throws Throwable
     */
    protected function post(string $route, array $body): mixed
    {
        $request = self::request();
        $request->getHeaders()->set('X-Http-Method-Override', value: 'POST');
        $request->setBodyParams($body);

        return Craft::$app->runAction($route);
    }

    /**
     * Renders a template response the way Craft would send it.
     *
     * @throws Throwable
     */
    protected function render(Response $response): string
    {
        $template = $response->getBehavior(TemplateResponseBehavior::NAME);

        if (! $template instanceof TemplateResponseBehavior) {
            throw new Exception('The response is not a template response.');
        }

        return self::view()->renderTemplate($template->template, $template->variables);
    }

    /**
     * @throws Exception
     * @throws InvalidValueException
     */
    protected function setUpCpRequest(): void
    {
        $request                       = self::request();
        $this->csrfValidation          = $request->enableCsrfValidation;
        $request->enableCsrfValidation = false;
        $request->setIsCpRequest(true);
        $this->templateMode = self::view()->getTemplateMode();
        self::view()->setTemplateMode(View::TEMPLATE_MODE_CP);

        $user = User::find()->admin(true)->one();
        Craft::$app->getUser()->setIdentity($user instanceof User ? $user : null);
    }

    /**
     * @throws Exception
     * @throws InvalidValueException
     */
    protected function tearDownCpRequest(): void
    {
        $request = self::request();
        $request->getHeaders()->remove('X-Http-Method-Override');
        $request->setBodyParams([]);
        $request->setIsCpRequest(false);
        $request->enableCsrfValidation = $this->csrfValidation;
        self::view()->setTemplateMode($this->templateMode);
        Craft::$app->getResponse()->detachBehavior(TemplateResponseBehavior::NAME);
        Craft::$app->getUser()->setIdentity(null);
    }
}
