# Controllers

A controller extends `PhpMvc\Controllers\Controller`; its public action methods return an `ActionResponse`. Controllers are resolved from the container on each request, so constructor injection works.

## Defining a controller

```php
<?php

declare(strict_types=1);

namespace App\MyApp\Controllers;

use PhpMvc\Actions\Responses\ActionResponse;
use PhpMvc\Controllers\Controller;

final class ArticleController extends Controller
{
    public function __construct(
        private readonly ArticleRepository $articles,
    ) {
        parent::__construct();
    }

    public function index(): ActionResponse
    {
        return $this->view(model: (object) ['articles' => $this->articles->findAll()]);
    }

    public function show(int $id): ActionResponse
    {
        return $this->view(model: $this->articles->findById($id));
    }

    public function store(CreateArticleRequest $request): ActionResponse
    {
        $id = $this->articles->add($request->title, $request->body);

        return $this->redirectToAction('show', args: (object) ['id' => $id]);
    }
}
```

A constructor must call `parent::__construct()`: the base class initialises the response headers there, and `view()` / `redirectToAction()` fail with "Typed property ... `$headers` must not be accessed before initialization" otherwise.

## Responses

`Controller` has these protected helpers:

| Helper | Response | Status |
|--------|----------|--------|
| `view(?string $name = null, ?object $model = null, StatusCode $statusCode = StatusCode::Ok)` | `View` | given (200) |
| `redirectToAction(string $action, ?string $controller = null, ?object $args = null)` | `LocalRedirectTo` | 303 See Other |
| `redirectTo(string $url, ?array $args = [])` | `RedirectTo` | 302 Found |
| `addHeader(Header $header)` | adds a header (e.g. `SetCookie`) to the responses the controller returns afterwards | |

### `view()`

Renders `Views/<controller>/<name>.html`, where `<controller>` is the class's short name without `Controller` and `<name>` defaults to the calling action's name.

```php
return $this->view();                                   // Views/Article/index.html from index()
return $this->view('list', model: $page);               // Views/Article/list.html
return $this->view(model: $page, statusCode: StatusCode::NotFound);
```

`name` is relative to the controller's folder: `view('Shared/404')` looks for `Views/Article/Shared/404.html`. To render another folder's template, construct the response yourself: `new View('Shared/404', $model)` (`PhpMvc\Actions\Responses\View`, path relative to `Views/`, no extension).

`model` must be an object (an array is a `TypeError`); use `(object) [...]` or a class. Its properties are the template's top-level names; see [Views & Templates](views.md).

### `redirectToAction()`

```php
return $this->redirectToAction('index');                                     // same controller
return $this->redirectToAction('show', ArticleController::class, (object) ['id' => $id]);
```

The URL is built from the target route: `args` fill the path parameters, the rest become the query string. `LocalRedirectTo::create()` throws `\InvalidArgumentException` if the controller or action doesn't exist or a required action parameter is missing from `args`; the request handler throws `\RuntimeException` if no route points at that action. The `Location` header is the request's `Origin` header (or `RequestHandler`'s `$defaultHost`, empty by default) followed by the path.

### `redirectTo()`

```php
return $this->redirectTo('https://example.com/new-path', ['ref' => 'old']);
```

Only absolute `http`/`https` URLs; anything else throws `\InvalidArgumentException`.

## Action parameters

Filled from the route, query string and (for `POST` only) the parsed body; a `ServerRequestInterface` parameter receives the request. See [Request Binding](request-binding.md) for the rules and their limits.
