<?php

use TwigCsFixer\Config\Config;
use TwigCsFixer\File\Finder;
use TwigCsFixer\Rules\Literal\HashQuoteRule;
use TwigCsFixer\Rules\Literal\SingleQuoteRule;
use TwigCsFixer\Rules\Punctuation\PunctuationSpacingRule;
use TwigCsFixer\Rules\Punctuation\TrailingCommaMultiLineRule;
use TwigCsFixer\Ruleset\Ruleset;
use TwigCsFixer\Standard\TwigCsFixer;

$ruleset = new Ruleset();
$ruleset->addStandard(new TwigCsFixer());

// djlint owns the layout and the style of {{ }} expressions. These rules rewrite
// them back and forth, so they are disabled to avoid fighting with djlint.
$ruleset->removeRule(SingleQuoteRule::class);
$ruleset->removeRule(HashQuoteRule::class);
$ruleset->removeRule(PunctuationSpacingRule::class);
$ruleset->removeRule(TrailingCommaMultiLineRule::class);

$finder = (new Finder())
    ->in(__DIR__.'/templates')
;

$config = new Config();
$config->setRuleset($ruleset);
$config->setFinder($finder);

return $config;
