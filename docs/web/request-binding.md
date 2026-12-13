# Request Binding

`RequestHandler` fills each action parameter from one flat array of input, built as:

1. the query string (`getQueryParams()`),
2. overridden by the route's path parameters,
3. overridden by the parsed body (`getParsedBody()`), **only for `POST` routes**. `PUT`, `PATCH` and `DELETE` bodies are ignored.

The generated `index.php` sets the parsed body from `$_POST`, or from the JSON body when `Content-Type` starts with `application/json`.

## Parameter types

| Parameter type | Value |
|----------------|-------|
| `ServerRequestInterface` | the request |
| `int` | the input of the same name through `filter_var(FILTER_VALIDATE_INT)`, trimmed; invalid or missing → `null` |
| `float` | same with `FILTER_VALIDATE_FLOAT` |
| `string` | trimmed, line endings normalised to `\n`; missing → `null` |
| any class | built from the input as a request object (below) |
| `bool`, `array` | not supported on an action: the request fails with `Class "bool" does not exist`. Use them inside a request object. |
| no type | `null` |

A missing input uses the parameter's default value. Declare a parameter nullable (`?int $page = null`) when it may be absent or invalid; a non-nullable `int` that gets `null` is a `TypeError`.

## Request objects

A class parameter is constructed by matching its constructor parameters by name:

```php
final readonly class CreateArticleRequest
{
    public function __construct(
        public string $title = '',
        public string $body = '',
        public ?int $categoryId = null,
        public bool $publish = false,
    ) {}
}

public function store(CreateArticleRequest $request): ActionResponse { ... }
```

| Constructor parameter type | Value |
|----------------------------|-------|
| `int`, `float`, `string` | as for action parameters (invalid → `null`) |
| `bool` | `false` for empty, `"0"` or `"false"`; **any other value is `true`** (including `"off"` and `"no"`) |
| `DateTime`, `DateTimeImmutable` | constructed from the string |
| another class | built from the keys `name.field` (below) |
| `array` | needs `#[PhpMvc\Actions\ArrayOf(Type::class)]` (below); without it, input for that key fails the request |

A parameter with no input gets its default value, or `null` if it has none, so give every parameter a default or make it nullable. The framework doesn't validate: check the values in the request object or the action (resbooking's request objects had a `validate()` method returning an array of errors).

### Nested objects and arrays

Nested objects read flat keys with a dot, arrays read `name[index].field`:

```php
use PhpMvc\Actions\ArrayOf;

final readonly class ShippingRequest
{
    public function __construct(
        public ?AddressRequest $address = null,
        #[ArrayOf(TagRequest::class)] public array $tags = [],
    ) {}
}
```

```json
{"address.street": "Main St", "address.city": "Springfield", "tags[0].name": "php", "tags[1].name": "mvc"}
```

This works with a JSON body. It doesn't work with an HTML form: PHP's `$_POST` parser turns `address.street` into `address_street` and `tags[0][name]` into nested arrays, so those fields bind to nothing.

## Injecting the PSR-7 request

```php
use Psr\Http\Message\ServerRequestInterface;

public function upload(ServerRequestInterface $request): ActionResponse
{
    $files = $request->getUploadedFiles();
    // ...
}
```

The generated `index.php` doesn't copy `$_FILES` into the request; add `->withUploadedFiles(...)` there if you need uploads.
