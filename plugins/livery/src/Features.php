<?php

namespace QuackHost\Livery;

use App\Extensions\Features\FeatureService;

/**
 * Pelican's console features (what the console offers when a server prints a line it knows), and livery's: the
 * whitelist (Whitelist.php), for every egg that asks for Minecraft's EULA, which is every Minecraft Java server's. An
 * egg names its features itself, so without this an egg would have to be changed, and an egg updated from its source
 * would lose it again. Wings learns the line to watch for when the server next starts. LiveryProvider puts this in
 * Pelican's service's place.
 */
class Features extends FeatureService
{
    public static function from(FeatureService $pelican): self
    {
        $features = new self();

        foreach ($pelican->getAll() as $schema) {
            $features->register($schema);
        }

        $features->register(new Whitelist());

        return $features;
    }

    public function getActiveSchemas(?array $features = []): array
    {
        $features ??= [];

        if (in_array('eula', $features, true)) {
            $features[] = 'whitelist';
        }

        return parent::getActiveSchemas($features);
    }
}
