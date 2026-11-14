<?php

$ruleset = new TwigCsFixer\Ruleset\Ruleset();

// Carrega as regras padrão (PSR-12 / Twig)
$ruleset->addStandard(new TwigCsFixer\Standard\TwigCsFixer());

// Substitui a regra de indentação (por defeito usa 2 espaços)
$ruleset->removeRule(TwigCsFixer\Rules\Whitespace\IndentRule::class);
$ruleset->addRule(new TwigCsFixer\Rules\Whitespace\IndentRule(
    spaceRatio: 4,      // Número de espaços por nível de indentação (ex: 2 ou 4)
    useTab: false,      // true se quiser usar tabs em vez de espaços
));

$finder = (new TwigCsFixer\File\Finder())
    ->in(__DIR__.'/templates')
;

$config = new TwigCsFixer\Config\Config();
$config->setRuleset($ruleset);
$config->setFinder($finder);

return $config;
