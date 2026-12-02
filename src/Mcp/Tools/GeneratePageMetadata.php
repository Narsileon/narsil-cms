<?php

declare(strict_types=1);

namespace Narsil\Cms\Mcp\Tools;

#region USE

use DomainException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Services\Ai\MetadataGenerator;
use Narsil\Cms\Contracts\Actions\Mcp\GeneratePageMetadata as GeneratePageMetadataAction;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

#[IsReadOnly]
final class GeneratePageMetadata extends Tool
{
    #region PROPERTIES

    /**
     * @var string
     */
    protected string $description = 'Suggest a search description, Open Graph title, and Open Graph description from the editable page revision in the requested language. Suggestions are returned without saving.';

    #endregion

    #region PUBLIC METHODS

    /**
     * @param Request $request
     * @param GeneratePageMetadataAction $action
     *
     * @return Response|ResponseFactory
     */
    public function handle(Request $request, GeneratePageMetadataAction $action): Response|ResponseFactory
    {
        $arguments = $request->validate([
            'language' => ['required', 'string', 'regex:/^[a-zA-Z]{2,3}(?:[-_][a-zA-Z0-9]{2,8})*$/', 'max:35'],
            'page_id' => ['required', 'integer', 'min:1'],
        ]);

        $sitePage = SitePage::query()->find($arguments['page_id']);

        if (!$sitePage || Gate::denies(AbilityEnum::UPDATE, $sitePage))
        {
            $response = Response::error('The page is unavailable or you lack permission to edit it.');
        }
        else
        {
            try
            {
                $response = Response::structured($action->run($sitePage, $arguments['language']));
            }
            catch (DomainException $exception)
            {
                $response = Response::error($exception->getMessage());
            }
        }

        return $response;
    }

    /**
     * {@inheritDoc}
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return MetadataGenerator::schema($schema, GeneratePageMetadataAction::FIELDS);
    }

    /**
     * {@inheritDoc}
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'language' => $schema->string()->max(35)->description('Language tag of the page content, such as en or fr-CA.')->required(),
            'page_id' => $schema->integer()->min(1)->description('ID of the site page in Narsil.')->required(),
        ];
    }

    #endregion
}
