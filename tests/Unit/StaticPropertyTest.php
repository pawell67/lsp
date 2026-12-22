<?php

use App\Lsp\Detection\DetectedArguments;
use App\Lsp\Detection\Pattern;
use App\Lsp\Document;

test('static properties do not create dynamic properties on the surrounding context', function (string $content) {
    $dynamicProperties = [];

    set_error_handler(function (int $level, string $message) use (&$dynamicProperties) {
        if (str_starts_with($message, 'Creation of dynamic property')) {
            $dynamicProperties[] = $message;
        }

        return true;
    }, E_DEPRECATED);

    $document = new Document('file:///project/resources/views/welcome.blade.php', $content);

    $arguments = DetectedArguments::in($document)
        ->matching([Pattern::method('route')])
        ->strings();

    restore_error_handler();

    expect($dynamicProperties)->toBe([]);
    expect($arguments->map->value()->all())->toBe(['home']);
})->with([
    'binary expression' => ["<?php\n\nroute('home', Foo::\$bar . 'x');\n"],
    'condition'         => ["<?php\n\nif (Foo::\$bar) {\n    route('home');\n}\n"],
    'method condition'  => ["<?php\n\nclass Baz\n{\n    public function qux()\n    {\n        if (Foo::\$bar) {\n            route('home');\n        }\n    }\n}\n"],
    'arrow function'    => ["<?php\n\nroute('home', fn () => Foo::\$bar);\n"],
    'default parameter' => ["<?php\n\nfunction baz(\$qux = Foo::BAR)\n{\n    route('home');\n}\n"],
    'blade ternary'     => ["{{ Foo::\$bar ? route('home') : '' }}\n"],
]);
