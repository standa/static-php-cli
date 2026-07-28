<?php

declare(strict_types=1);

assert(class_exists('COM'));
assert(class_exists('variant'));
assert(class_exists('com_exception'));
assert(function_exists('variant_add'));

/* VARIANT conversion, which does not need a COM server to be registered */
$sum = variant_add(new variant(40), new variant(2));
assert(intval($sum) === 42);
$cat = variant_cat(new variant('com_'), new variant('dotnet'));
assert(strval($cat) === 'com_dotnet');

/* A ProgID that cannot resolve must surface as com_exception rather than a
   fatal error, which proves CoCreateInstance is reached and its HRESULT is
   translated into a PHP exception. */
$threw = false;
try {
    new COM('StaticPHP.NoSuchComServer.Invalid');
} catch (com_exception $e) {
    $threw = true;
}
assert($threw === true);

/* Real in-process automation against scrrun.dll, which is part of Windows
   itself, so no Office or other install is required. Exercises IDispatch
   property set, method call and property get, in both marshalling
   directions. */
$dict = new COM('Scripting.Dictionary');
$dict->Add('spc', 'static-php-cli');
$dict->Add(2, 'two');
assert($dict->Exists('spc') === true);
assert(strval($dict->Item('spc')) === 'static-php-cli');
assert(strval($dict->Item(2)) === 'two');
assert(intval($dict->Count) === 2);
$dict->Remove('spc');
assert(intval($dict->Count) === 1);
