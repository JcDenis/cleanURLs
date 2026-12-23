# README

[![Release](https://img.shields.io/github/v/release/jcdenis/cleanUrls?color=lightblue)](https://github.com/JcDenis/cleanUrls/releases)
![Date](https://img.shields.io/github/release-date/jcdenis/cleanUrls?color=red)
[![Dotclear](https://img.shields.io/badge/dotclear-v2.39-137bbb.svg)](https://fr.dotclear.org/download)
[![Repository](https://img.shields.io/badge/repository-official-9ac123.svg)](https://dotclear.org/plugin/detail/cleanUrls)
[![License](https://img.shields.io/github/license/jcdenis/cleanUrls?color=white)](https://github.com/JcDenis/cleanUrls/blob/master/LICENSE)

## ABOUT

_cleanUrls_ is a plugin for the open-source web publishing software called [Dotclear](https://www.dotclear.org).

> It removes diacritics and punctuation from URLs...

A [user guide in French](https://github.com/JcDenis/cleanURLs/blob/master/docs/fr/utilisation.md) is available.

## REQUIREMENTS

* Dotclear 2.39
* PHP 8.2+

## USAGE

First install _cleanURLs_, manualy from a zip package or from 
Dotclear plugins repository. (See Dotclear's documentation to know how do this)

Then when a post is created or updated, its URL is cleaned automagically:
accents are removed, punctuation is replaced by dashes.

Options in blog settings choose how accents are removed (table of the plugin or of Dotclear)
and which characters are replaced by dashes.

Another option converts URLs of new posts to lower case,
and a maintenance task converts URLs of all existing posts of the blog to lower case
(old addresses no longer work after that).

## LINKS

* [User guide (in French)](https://github.com/JcDenis/cleanURLs/blob/master/docs/fr/utilisation.md)
* [License](https://github.com/JcDenis/cleanURLs/blob/master/LICENSE)
* [Packages & details](https://github.com/JcDenis/cleanURLs/releases) (or on [Repository](https://dotclear.org/plugin/detail/cleanURLs))
* [Sources & contributions](https://github.com/JcDenis/cleanURLs)
* [Issues & security](https://github.com/JcDenis/cleanURLs/issues)

## CONTRIBUTORS

* Pierre Rudloff (author)
* Jean-Christian Denis (latest)
* Claude (AI assistant by Anthropic)

You are welcome to contribute to this code.
