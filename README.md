# InIT DRY - InIT.biz package with useful classes and helpers.

![SEO Storm - ultimate SEO tool for OctoberCMS](https://raw.githubusercontent.com/initbiz/initdry-plugin/master/docs/init-dry.png)

This is a repo of OctoberCMS plugin by [InIT.biz](https://init.biz).

## Introduction

A collection of useful classes and helpers that can save you a bundle of development time.

## `PluginRegistrationManager`

The `PluginRegistrationManager` was created to run and merge the output of any register methods from `Plugin.php` in your system. Using the manager you can define your own register*something* method which returns an array of merged arrays.

The manager is `Singleton` so the example usage would be as follows:

```php
    $pluginRegistrationManager = PluginRegistrationManager::instance();
    $registeredDefinitions = $pluginRegistrationManager->runMethod('registerMyPluginDefinitions');
```

## `Helpers`

Class with commonly used functions that do not belong to any other helpers.

    getUser() : mixed
        Get currently logged in user and timestamp 'last seen'
        Returns:
            mixed — (User || null)

    getFileListToDropdown() : array
        Helper to be used in models to list all cms pages in dropdown
        Returns:
            array — pages base file names

    getPageUrl(string  $pageCode, \Cms\Classes\Theme  $theme = null) : string
        Get url of page using page code
        Parameters:
            string 	$pageCode page code
            \Cms\Classes\Theme 	$theme theme object
        Returns:
            string — url

## `StringHelpers`

Class with string helpers.

    random_str(integer  $length, string  $keyspace = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ') : string
        A method by Scott Arciszewski: https://stackoverflow.com/a/31107425
        Generate a random string, using a cryptographically secure
        pseudorandom number generator (random_int)
        Parameters:
            integer $length How many characters do we want?
            string 	$keyspace A string of all possible characters to select from
        Returns:
            string

    ucwords(string  $string, array  $delimiters = array(' ', '-', '\'', '"', ".")) : string
        Upper case every word after the delimiter
        Parameters:
            string 	$string     string to upper case after all delimiters
            array 	$delimiters array of delimiters to uppercase after
        Returns:
            string — parsed string

    mb_ucfirst(string  $string, string  $encoding = 'UTF-8') : string
        First letter uppercase in string
        Parameters:
            string 	$string   string to make first letter upper case
            string 	$encoding encoding
        Returns:
            string — First letter uppercased string

## Image size of a file

`System\Models\File` gets `getWidth()` and `getHeight()`: the image's size, or `null` when
the file is missing, broken or not an image. The core's `file.width` and `file.height`
throw then and break the whole page:

```twig
    <img src="{{ file.getPath() }}" width="{{ file.getWidth() }}" height="{{ file.getHeight() }}">
```

## Caching pages in Cloudflare

Cloudflare can cache the pages of visitors without a session and serve them without asking the
server. It doesn't cache responses that set a cookie, and Laravel sets the session cookie on
every response. InitDry leaves it out where the session isn't needed:

- a visitor gets the session cookie only when something is saved in their session (a flash
  message, a cart), the page has a form with the CSRF token or a form is sent without AJAX;
- pages without the cookie can be cached for `INITDRY_GUEST_MAX_AGE` seconds (600 by default);
- errors, redirects, responses with `Cache-Control: no-store` and pages of logged in backend
  users are never made cacheable;
- when the session is empty again, the cookie is removed on the visitor's next page;
- `redirect()->back()` still works, through the `Referer` header.

Laravel's own session keys `_token`, `_previous` and `_flash` don't count as saved
(`ignored_session_keys`).

> **Important**: Don't key anything by `Session::getId()` alone: without a write to the session
> the visitor gets a new ID on every request. Store the data with `Session::put()`.

### Step 1: turn it on

```bash
INITDRY_DROP_GUEST_COOKIE=true
```

If you have something that differs per visitor, put it into a lazy partial, loaded by
`{% framework extras %}` after the page (AJAX needs no CSRF token):

```twig
{% ajaxPartial 'partial-name' lazy %}
```

### Step 2: the Cloudflare rule

One [cache rule](https://developers.cloudflare.com/cache/how-to/cache-rules/) (any plan,
Caching → Cache Rules), with `backend.uri` in place of `/admin` when it differs:

- expression:

    ```
    (http.host eq "example.com"
     and not http.cookie contains "october_session"
     and not starts_with(http.request.uri.path, "/admin"))
    ```

- Cache eligibility: Eligible for cache;
- Edge TTL: Use cache-control header if present, bypass cache if not;
- Browser TTL: Respect origin TTL (Bypass cache adds `no-store` to every cached response).

Changes show up after `INITDRY_GUEST_MAX_AGE` seconds, at once with Purge Everything.
