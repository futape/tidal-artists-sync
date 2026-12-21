# TidalArtistsSync

[![Stand With Ukraine](https://raw.githubusercontent.com/vshymanskyy/StandWithUkraine/main/badges/StandWithUkraine.svg)](https://stand-with-ukraine.pp.ua)

Synchronize a user's Tidal track collection with artist playlists.

## Motivation

When switching from Spotify to Tidal, the feature I was missing most, was the ability to jump to an artist's tracks,
I added to my collection, right from the artist's page.

This is my typical workflow as I often know what artist I want to listen to, but not what exact track.

Sure, I could filter my track collection for an artist, but that comes with lots of limitations like the disability to
shuffle those filtered tracks.

## What it Does

This application scans your entire track collection and for each artist of each track, creates a private
*artist playlist* and adds that track to the playlist.

Also, it removes tracks, that are no longer part of your collection, from the artist playlists and removes empty ones.

As the Tidal API has quite low rate limits, the application emits only one request every five seconds.
Therefore, synchronization runs, especially the initial one, may take lots of time, depending on the size of your track
collection.

## How to Use

Log into [developer.tidal.com](https://developer.tidal.com) with your Tidal credentials and create an app.\
Allow the scopes `collection.read`, `playlists.read` and `playlists.write`.\
Choose an OAuth redirect URL matching your setup and targeting the `/auth.php` endpoint.
For example use `http://127.0.0.1:8080/auth.php` if you run the application on your local host on port 8080.

Copy the `.env.dist` file to `.env` and add your app's client ID, client secret and the redirect URL you have entered.\
Edit `compose.yaml` and `crontab` as needed.

Build and run the application using Docker Compose:

```shell
# Ensure www-data user can write to var directory
chown 33:33 var
docker compose up
```

Get an API access token by opening `http://127.0.0.1:8080/auth.php`, logging into Tidal and granting access.

The sync is executed periodically according to the `crontab` file.\
You can issue a sync manually using `docker compose exec cron php /app/bin/sync.php`.

## State of the Project

The project is under active development.

The application runs fairly stable but still requires some polishing.

## Todo

+ [ ] Add support for merging multiple artists into one artist playlist (useful if there are multiple Tidal artists for
      a single artist)

## License

MIT
