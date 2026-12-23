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

    <img src="{{ file.getPath() }}" width="{{ file.getWidth() }}" height="{{ file.getHeight() }}">

## No session cookie on pages of visitors without a session

With `INITDRY_DROP_GUEST_COOKIE=true` a GET page of a visitor without a session cookie goes
out without the session cookie and with `Cache-Control: public, max-age=0, s-maxage=600`
(`INITDRY_GUEST_MAX_AGE`), so a CDN such as Cloudflare can cache it, unless the page stored
something in the session or prints the session's CSRF token (a form).

The CDN has to skip its cache for requests that carry the session cookie (`october_session`
by default).

### What differs per visitor loads after the page

The cached page is the same for everyone, so whatever depends on the visitor or their
session goes into a lazy AJAX partial:

    {% ajaxPartial 'partial-name' lazy %}

The page prints an empty placeholder and the framework (`{% framework extras %}`) requests
the partial right after the load. The request runs the page with its components, so the
partial sees them like any other, and it starts the session as usual. Scripts in the partial
run when it arrives, after the page's load events. AJAX requests are protected by their
header, not by the CSRF token, so the partial needs no token in the page.

### Cloudflare

One [cache rule](https://developers.cloudflare.com/cache/how-to/cache-rules/) (any plan,
Caching → Cache Rules) lets the site decide what gets cached:

- expression (use the `backend.uri` path instead of `/admin` when it differs):

          (http.host eq "example.com"
           and not http.cookie contains "october_session"
           and not starts_with(http.request.uri.path, "/admin"))

- Cache eligibility: Eligible for cache;
- Edge TTL: Use cache-control header if present, bypass cache if not.

Cloudflare then keeps only the pages sent as `public, s-maxage=…` and passes the rest
(`private`, `Set-Cookie`, no header) to the server. Changes show up after
`INITDRY_GUEST_MAX_AGE` seconds, sooner with Caching → Configuration → Purge Everything.
