<?php
use App\User\Controllers\Franchise\CampaignController;
use FastRoute\RouteCollector;

return function (RouteCollector $r) {
    $r->addRoute('GET', '/franchise/campaigns', ['controller'=>CampaignController::class, 'method'=>'index']);
    $r->addRoute('POST', '/franchise/campaigns', ['controller'=>CampaignController::class, 'method'=>'save']);
    $r->addRoute('GET', '/franchise/campaigns/new', ['controller'=>CampaignController::class, 'method'=>'create']);
    $r->addRoute('GET', '/franchise/campaigns/{id:\d+}', ['controller'=>CampaignController::class, 'method'=>'show']);
    $r->addRoute('GET', '/franchise/campaigns/{id:\d+}/edit', ['controller'=>CampaignController::class, 'method'=>'edit']);
    $r->addRoute('POST', '/franchise/campaigns/analysis', ['controller'=>CampaignController::class, 'method'=>'analysis']);
    $r->addRoute('POST', '/franchise/campaigns/{id:\d+}/images', ['controller'=>CampaignController::class, 'method'=>'image']);
};
