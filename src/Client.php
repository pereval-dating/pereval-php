<?php
declare(strict_types=1);

namespace Pereval;

final class Client
{
    public Capabilities $capabilities;
    public Integration $integration;
    public Media $media;
    public Health $health;
    public Languages $languages;
    public Attributes $attributes;
    public Actions $actions;
    public Audience $audience;
    public Exchange $exchange;
    public Reactions $reactions;
    public Members $members;
    public Feed $feed;
    public Likes $likes;
    public Matches $matches;
    public Messages $messages;
    public Events $events;
    public Moderation $moderation;
    public Photos $photos;
    public Commerce $commerce;
    public Mcp $mcp;
    public Webhooks $webhooks;

    /** @param Middleware[] $middleware First registered is outermost. */
    public function __construct(
        string $apiKey,
        string $origin = 'https://api.pereval.dating',
        string $webhookSecret = '',
        string $commerceKey = '',
        ?Transport $transport = null,
        ?Logger $logger = null,
        array $middleware = [],
        string $mcpKey = ''
    ) {
        $transport = $transport ?? new CurlTransport();
        foreach (array_reverse($middleware) as $layer) {
            if (!$layer instanceof Middleware) {
                throw new \InvalidArgumentException('Expected a Pereval middleware');
            }
            $transport = $layer->wrap($transport);
        }
        $http = new Http($apiKey, $origin, $commerceKey, $transport, $logger, $mcpKey);
        $this->capabilities = new Capabilities($http);
        $this->integration = new Integration($http);
        $this->media = new Media($http);
        $this->health = new Health($http);
        $this->languages = new Languages($http);
        $this->attributes = new Attributes($http);
        $this->actions = new Actions($http);
        $this->audience = new Audience($http);
        $this->exchange = new Exchange($http);
        $this->reactions = new Reactions($http);
        $this->members = new Members($http);
        $this->feed = new Feed($http);
        $this->likes = new Likes($http);
        $this->matches = new Matches($http);
        $this->messages = new Messages($http);
        $this->events = new Events($http);
        $this->moderation = new Moderation($http);
        $this->photos = new Photos($http);
        $this->commerce = new Commerce($http);
        $this->mcp = new Mcp($http);
        $this->webhooks = new Webhooks($webhookSecret);
    }

    /** Create an MCP client without giving it a REST key. */
    public static function forMcp(
        string $mcpKey,
        string $origin = 'https://api.pereval.dating',
        ?Transport $transport = null,
        ?Logger $logger = null,
        array $middleware = []
    ): self {
        return new self('', $origin, '', '', $transport, $logger, $middleware, $mcpKey);
    }
}
