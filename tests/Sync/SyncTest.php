<?php

declare(strict_types=1);

use Futape\TidalArtistsSync\FileReaderWriter;
use Futape\TidalArtistsSync\StreamLogger;
use Futape\TidalArtistsSync\Sync\ArtistPlaylist;
use Futape\TidalArtistsSync\Sync\Sync;
use Futape\TidalArtistsSync\Sync\SyncContext;
use Futape\TidalArtistsSync\TidalClient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

#[CoversClass(Sync::class)]
#[UsesClass(SyncContext::class)]
#[UsesClass(ArtistPlaylist::class)]
class SyncTest extends TestCase
{
    #[Test]
    public function syncCreatesArtistPlaylists(): void
    {
        $tidalClient = $this->createMock(TidalClient::class);
        $responses = [];

        $getUserCollectionTracksRequest = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::once())
            ->method('getUserCollectionTracksRequest')
            ->with(
                [
                    'locale' => 'en-US',
                ]
            )
            ->willReturn($getUserCollectionTracksRequest);
        $responses[] = [
            $getUserCollectionTracksRequest,
            <<<'JSON'
                {
                  "data": {
                    "id": "asdf",
                    "type": "userCollectionTracks",
                    "attributes": {
                      "numberOfItems": 4,
                      "lastModifiedAt": "2026-12-10T23:01:27.975Z"
                    }
                  },
                  "links": {
                    "self": "/userCollectionTracks/me?locale=en-US"
                  }
                }
                JSON
        ];

        $getPlaylistsRequest1 = $this->createStub(RequestInterface::class);
        $getPlaylistsRequest2 = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::exactly(2))
            ->method('getPlaylistsRequest')
            ->withParameterSetsInOrder(
                [
                    [
                        'filter' => [
                            'owners.id' => 'me'
                        ],
                        'includeLinkage' => ['items'],
                        'countryCode' => 'US',
                    ],
                    null,
                ],
                [
                    [],
                    '/playlists?filter%5Bowners.id%5D=me&includeLinkage=items&countryCode=US&page%5Bcursor%5D=eyJ2ZXJzaW9uIjoxLCJvd25lclVzZXJJZCI6MjA4NzQ2MzY4LCJzb3J0IjoiQ1JFQVRFRF9BVCIsInNvcnREaXJlY3Rpb24iOiJERVNDIiwicGxheWxpc3RJZCI6ImUyZTEyNTgxLWQ2YzItNDFhNi04Mzc3LTJmOTVmMTEwNzU0MCIsInRpbWVzdGFtcCI6IjIwMjYtMDktMjdUMTg6MzA6MzcuMjc3NTQ0Iiwic2VsZWN0b3IiOiJPV05FUiJ9',
                ],
            )
            ->willReturnOnConsecutiveCalls(
                $getPlaylistsRequest1,
                $getPlaylistsRequest2,
            );
        $responses[] = [
            $getPlaylistsRequest1,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "e4df2b15-ed93-4c51-9d95-9e3c1643ac1d",
                      "type": "playlists",
                      "attributes": {
                        "name": "Playlist 1",
                        "description": "",
                        "bounded": true,
                        "duration": "PT5M0S",
                        "numberOfItems": 1,
                        "numberOfTrackItems": 1,
                        "numberOfVideoItems": 0,
                        "externalLinks": [
                          {
                            "href": "https://listen.tidal.com/playlist/e4df2b15-ed93-4c51-9d95-9e3c1643ac1d",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/e4df2b15-ed93-4c51-9d95-9e3c1643ac1d?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_ANDROID"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/e4df2b15-ed93-4c51-9d95-9e3c1643ac1d?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_IOS"
                            }
                          },
                          {
                            "href": "https://listen.tidal.com/playlist/e4df2b15-ed93-4c51-9d95-9e3c1643ac1d?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_WEB"
                            }
                          }
                        ],
                        "createdAt": "2026-10-04T17:44:50.733422Z",
                        "lastModifiedAt": "2026-11-17T15:21:51.185704Z",
                        "accessType": "UNLISTED",
                        "playlistType": "USER",
                        "numberOfFollowers": 0
                      },
                      "relationships": {
                        "items": {
                          "data": [
                            {
                              "id": "900",
                              "type": "tracks",
                              "meta": {
                                "itemId": "e60ecce3-d8d7-4567-ab06-0c81e030004a",
                                "addedAt": "2026-10-04T17:44:51.893078Z"
                              }
                            }
                          ],
                          "links": {
                            "self": "/playlists/e4df2b15-ed93-4c51-9d95-9e3c1643ac1d/relationships/items?countryCode=US"
                          }
                        }
                      }
                    },
                    {
                      "id": "1e48eea6-aa65-47a1-8cca-ad54df3d1122",
                      "type": "playlists",
                      "attributes": {
                        "name": "Playlist 2",
                        "description": "",
                        "bounded": true,
                        "duration": "PT5M0S",
                        "numberOfItems": 1,
                        "numberOfTrackItems": 1,
                        "numberOfVideoItems": 0,
                        "externalLinks": [
                          {
                            "href": "https://listen.tidal.com/playlist/1e48eea6-aa65-47a1-8cca-ad54df3d1122",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/1e48eea6-aa65-47a1-8cca-ad54df3d1122?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_ANDROID"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/1e48eea6-aa65-47a1-8cca-ad54df3d1122?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_IOS"
                            }
                          },
                          {
                            "href": "https://listen.tidal.com/playlist/1e48eea6-aa65-47a1-8cca-ad54df3d1122?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_WEB"
                            }
                          }
                        ],
                        "createdAt": "2026-10-04T17:44:50.733422Z",
                        "lastModifiedAt": "2026-11-17T15:21:51.185704Z",
                        "accessType": "UNLISTED",
                        "playlistType": "USER",
                        "numberOfFollowers": 0
                      },
                      "relationships": {
                        "items": {
                          "data": [
                            {
                              "id": "901",
                              "type": "tracks",
                              "meta": {
                                "itemId": "cf87095b-3600-44f0-aed7-abdf252832f4",
                                "addedAt": "2026-10-04T17:44:51.893078Z"
                              }
                            }
                          ],
                          "links": {
                            "self": "/playlists/1e48eea6-aa65-47a1-8cca-ad54df3d1122/relationships/items?countryCode=US"
                          }
                        }
                      }
                    },
                    {
                      "id": "e2e12581-d6c2-41a6-8377-2f95f1107540",
                      "type": "playlists",
                      "attributes": {
                        "name": "Playlist 3",
                        "description": "",
                        "bounded": true,
                        "duration": "PT5M0S",
                        "numberOfItems": 1,
                        "numberOfTrackItems": 1,
                        "numberOfVideoItems": 0,
                        "externalLinks": [
                          {
                            "href": "https://listen.tidal.com/playlist/e2e12581-d6c2-41a6-8377-2f95f1107540",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/e2e12581-d6c2-41a6-8377-2f95f1107540?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_ANDROID"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/e2e12581-d6c2-41a6-8377-2f95f1107540?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_IOS"
                            }
                          },
                          {
                            "href": "https://listen.tidal.com/playlist/e2e12581-d6c2-41a6-8377-2f95f1107540?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_WEB"
                            }
                          }
                        ],
                        "createdAt": "2026-10-04T17:44:50.733422Z",
                        "lastModifiedAt": "2026-11-17T15:21:51.185704Z",
                        "accessType": "UNLISTED",
                        "playlistType": "USER",
                        "numberOfFollowers": 0
                      },
                      "relationships": {
                        "items": {
                          "data": [
                            {
                              "id": "902",
                              "type": "tracks",
                              "meta": {
                                "itemId": "f141f50c-3aea-4e07-be7d-8ea246d512a5",
                                "addedAt": "2026-10-04T17:44:51.893078Z"
                              }
                            }
                          ],
                          "links": {
                            "self": "/playlists/e2e12581-d6c2-41a6-8377-2f95f1107540/relationships/items?countryCode=US"
                          }
                        }
                      }
                    }
                  ],
                  "links": {
                    "self": "/playlists?filter%5Bowners.id%5D=me&includeLinkage=items&countryCode=US",
                    "next": "/playlists?filter%5Bowners.id%5D=me&includeLinkage=items&countryCode=US&page%5Bcursor%5D=eyJ2ZXJzaW9uIjoxLCJvd25lclVzZXJJZCI6MjA4NzQ2MzY4LCJzb3J0IjoiQ1JFQVRFRF9BVCIsInNvcnREaXJlY3Rpb24iOiJERVNDIiwicGxheWxpc3RJZCI6ImUyZTEyNTgxLWQ2YzItNDFhNi04Mzc3LTJmOTVmMTEwNzU0MCIsInRpbWVzdGFtcCI6IjIwMjYtMDktMjdUMTg6MzA6MzcuMjc3NTQ0Iiwic2VsZWN0b3IiOiJPV05FUiJ9",
                    "meta": {
                      "nextCursor": "eyJ2ZXJzaW9uIjoxLCJvd25lclVzZXJJZCI6MjA4NzQ2MzY4LCJzb3J0IjoiQ1JFQVRFRF9BVCIsInNvcnREaXJlY3Rpb24iOiJERVNDIiwicGxheWxpc3RJZCI6ImUyZTEyNTgxLWQ2YzItNDFhNi04Mzc3LTJmOTVmMTEwNzU0MCIsInRpbWVzdGFtcCI6IjIwMjYtMDktMjdUMTg6MzA6MzcuMjc3NTQ0Iiwic2VsZWN0b3IiOiJPV05FUiJ9"
                    }
                  }
                }
                JSON
        ];
        $responses[] = [
            $getPlaylistsRequest2,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "64dec150-3632-4ca0-9017-5f9f9ee3fcf3",
                      "type": "playlists",
                      "attributes": {
                        "name": "\ud83d\udc64 Artist 1",
                        "description": "Created by TidalArtistsSync",
                        "bounded": true,
                        "duration": "PT30M0S",
                        "numberOfItems": 4,
                        "numberOfTrackItems": 4,
                        "numberOfVideoItems": 0,
                        "externalLinks": [
                          {
                            "href": "https://listen.tidal.com/playlist/64dec150-3632-4ca0-9017-5f9f9ee3fcf3",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/64dec150-3632-4ca0-9017-5f9f9ee3fcf3?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_ANDROID"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/64dec150-3632-4ca0-9017-5f9f9ee3fcf3?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_IOS"
                            }
                          },
                          {
                            "href": "https://listen.tidal.com/playlist/64dec150-3632-4ca0-9017-5f9f9ee3fcf3?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_WEB"
                            }
                          }
                        ],
                        "createdAt": "2026-10-04T17:44:50.733422Z",
                        "lastModifiedAt": "2026-11-17T15:21:51.185704Z",
                        "accessType": "UNLISTED",
                        "playlistType": "USER",
                        "numberOfFollowers": 0
                      },
                      "relationships": {
                        "items": {
                          "data": [
                            {
                              "id": "100",
                              "type": "tracks",
                              "meta": {
                                "itemId": "64a42e10-c4fd-469b-a0ae-22316bfe33ea",
                                "addedAt": "2026-10-04T17:44:51.893078Z"
                              }
                            },
                            {
                              "id": "300",
                              "type": "tracks",
                              "meta": {
                                "itemId": "fe35e8b0-9b75-4e21-a1ae-7b14728736c8",
                                "addedAt": "2026-10-04T17:44:51.893078Z"
                              }
                            },
                            {
                              "id": "301",
                              "type": "tracks",
                              "meta": {
                                "itemId": "c841270d-8099-4a06-a9c0-f33c2a46f41b",
                                "addedAt": "2026-10-04T17:44:51.893078Z"
                              }
                            }
                          ],
                          "links": {
                            "self": "/playlists/64dec150-3632-4ca0-9017-5f9f9ee3fcf3/relationships/items?countryCode=US",
                            "next": "/playlists/64dec150-3632-4ca0-9017-5f9f9ee3fcf3/relationships/items?countryCode=US&page%5Bcursor%5D=eyJ2ZXJzaW9uIjoxLCJwbGF5bGlzdElkIjoiNjRkZWMxNTAtMzYzMi00Y2EwLTkwMTctNWY5ZjllZTNmY2YzIiwic29ydCI6IklURU1fSU5ERVgiLCJzb3J0RGlyZWN0aW9uIjoiQVNDIiwicm93SWQiOjE3MTQxNDUzNjg4LCJpbmRleFNvcnRWYWx1ZSI6MjAwMDAwMCwiYWRkZWRBdCI6IjIwMjYtMDgtMzBUMDA6NDk6MzcuMDM5MDY3In0=",
                            "meta": {
                              "nextCursor": "eyJ2ZXJzaW9uIjoxLCJwbGF5bGlzdElkIjoiNjRkZWMxNTAtMzYzMi00Y2EwLTkwMTctNWY5ZjllZTNmY2YzIiwic29ydCI6IklURU1fSU5ERVgiLCJzb3J0RGlyZWN0aW9uIjoiQVNDIiwicm93SWQiOjE3MTQxNDUzNjg4LCJpbmRleFNvcnRWYWx1ZSI6MjAwMDAwMCwiYWRkZWRBdCI6IjIwMjYtMDgtMzBUMDA6NDk6MzcuMDM5MDY3In0="
                            }
                          }
                        }
                      }
                    },
                    {
                      "id": "c5171890-c556-4b1e-bb9c-dc98efb820d6",
                      "type": "playlists",
                      "attributes": {
                        "name": "\ud83d\udc64 Artist 6",
                        "description": "Created by TidalArtistsSync",
                        "bounded": true,
                        "duration": "PT5M0S",
                        "numberOfItems": 1,
                        "numberOfTrackItems": 1,
                        "numberOfVideoItems": 0,
                        "externalLinks": [
                          {
                            "href": "https://listen.tidal.com/playlist/c5171890-c556-4b1e-bb9c-dc98efb820d6",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/c5171890-c556-4b1e-bb9c-dc98efb820d6?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_ANDROID"
                            }
                          },
                          {
                            "href": "https://tidal.com/playlist/c5171890-c556-4b1e-bb9c-dc98efb820d6?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_IOS"
                            }
                          },
                          {
                            "href": "https://listen.tidal.com/playlist/c5171890-c556-4b1e-bb9c-dc98efb820d6?play=true",
                            "meta": {
                              "type": "TIDAL_AUTOPLAY_WEB"
                            }
                          }
                        ],
                        "createdAt": "2026-10-04T17:44:50.733422Z",
                        "lastModifiedAt": "2026-11-17T15:21:51.185704Z",
                        "accessType": "UNLISTED",
                        "playlistType": "USER",
                        "numberOfFollowers": 0
                      },
                      "relationships": {
                        "items": {
                          "data": [
                            {
                              "id": "904",
                              "type": "tracks",
                              "meta": {
                                "itemId": "19e1c9dd-ef09-4f62-8e18-780f961e3d6b",
                                "addedAt": "2026-10-04T17:44:51.893078Z"
                              }
                            }
                          ],
                          "links": {
                            "self": "/playlists/c5171890-c556-4b1e-bb9c-dc98efb820d6/relationships/items?countryCode=US"
                          }
                        }
                      }
                    }
                  ],
                  "links": {
                    "self": "/playlists?filter%5Bowners.id%5D=me&includeLinkage=items&countryCode=US&page%5Bcursor%5D=eyJ2ZXJzaW9uIjoxLCJvd25lclVzZXJJZCI6MjA4NzQ2MzY4LCJzb3J0IjoiQ1JFQVRFRF9BVCIsInNvcnREaXJlY3Rpb24iOiJERVNDIiwicGxheWxpc3RJZCI6ImUyZTEyNTgxLWQ2YzItNDFhNi04Mzc3LTJmOTVmMTEwNzU0MCIsInRpbWVzdGFtcCI6IjIwMjYtMDktMjdUMTg6MzA6MzcuMjc3NTQ0Iiwic2VsZWN0b3IiOiJPV05FUiJ9"
                  }
                }
                JSON
        ];

        $getPlaylistTracksRequest = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::once())
            ->method('getPlaylistTracksRequest')
            ->with(
                '64dec150-3632-4ca0-9017-5f9f9ee3fcf3',
                [],
                '/playlists/64dec150-3632-4ca0-9017-5f9f9ee3fcf3/relationships/items?countryCode=US&page%5Bcursor%5D=eyJ2ZXJzaW9uIjoxLCJwbGF5bGlzdElkIjoiNjRkZWMxNTAtMzYzMi00Y2EwLTkwMTctNWY5ZjllZTNmY2YzIiwic29ydCI6IklURU1fSU5ERVgiLCJzb3J0RGlyZWN0aW9uIjoiQVNDIiwicm93SWQiOjE3MTQxNDUzNjg4LCJpbmRleFNvcnRWYWx1ZSI6MjAwMDAwMCwiYWRkZWRBdCI6IjIwMjYtMDgtMzBUMDA6NDk6MzcuMDM5MDY3In0=',
            )
            ->willReturn($getPlaylistTracksRequest);
        $responses[] = [
            $getPlaylistTracksRequest,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "302",
                      "type": "tracks",
                      "meta": {
                        "itemId": "97fb1297-ad9d-465c-95fd-96c6be660710",
                        "addedAt": "2026-08-30T09:30:24.816707Z"
                      }
                    }
                  ],
                  "links": {
                    "self": "/playlists/64dec150-3632-4ca0-9017-5f9f9ee3fcf3/relationships/items?countryCode=US&page%5Bcursor%5D=eyJ2ZXJzaW9uIjoxLCJwbGF5bGlzdElkIjoiNjRkZWMxNTAtMzYzMi00Y2EwLTkwMTctNWY5ZjllZTNmY2YzIiwic29ydCI6IklURU1fSU5ERVgiLCJzb3J0RGlyZWN0aW9uIjoiQVNDIiwicm93SWQiOjE3MTQxNDUzNjg4LCJpbmRleFNvcnRWYWx1ZSI6MjAwMDAwMCwiYWRkZWRBdCI6IjIwMjYtMDgtMzBUMDA6NDk6MzcuMDM5MDY3In0="
                  }
                }
                JSON
        ];

        $getUserCollectionTracksItemsRequest1 = $this->createStub(RequestInterface::class);
        $getUserCollectionTracksItemsRequest2 = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::exactly(2))
            ->method('getUserCollectionTracksItemsRequest')
            ->withParameterSetsInOrder(
                [
                    [
                        'sort' => ['-addedAt'],
                        'locale' => 'en-US',
                    ],
                    null,
                ],
                [
                    [],
                    '/userCollectionTracks/me/relationships/items?sort=-addedAt&locale=en-US&page%5Bcursor%5D=3',
                ],
            )
            ->willReturnOnConsecutiveCalls(
                $getUserCollectionTracksItemsRequest1,
                $getUserCollectionTracksItemsRequest2,
            );
        $responses[] = [
            $getUserCollectionTracksItemsRequest1,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "100",
                      "type": "tracks",
                      "meta": {
                        "addedAt": "2026-12-10T23:01:28.022Z"
                      }
                    },
                    {
                      "id": "101",
                      "type": "tracks",
                      "meta": {
                        "addedAt": "2026-12-07T06:29:27.422Z"
                      }
                    },
                    {
                      "id": "102",
                      "type": "tracks",
                      "meta": {
                        "addedAt": "2026-12-07T06:29:24.760Z"
                      }
                    }
                  ],
                  "links": {
                    "self": "/userCollectionTracks/me/relationships/items?sort=-addedAt&locale=en-US",
                    "next": "/userCollectionTracks/me/relationships/items?sort=-addedAt&locale=en-US&page%5Bcursor%5D=3",
                    "meta": {
                      "nextCursor": "3"
                    }
                  }
                }
                JSON
        ];
        $responses[] = [
            $getUserCollectionTracksItemsRequest2,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "103",
                      "type": "tracks",
                      "meta": {
                        "addedAt": "2026-12-06T16:25:15.069Z"
                      }
                    }
                  ],
                  "links": {
                    "self": "/userCollectionTracks/me/relationships/items?sort=-addedAt&locale=en-US&page%5Bcursor%5D=3"
                  }
                }
                JSON
        ];

        $getTracksRequest1 = $this->createStub(RequestInterface::class);
        $getTracksRequest2 = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::exactly(2))
            ->method('getTracksRequest')
            ->withParameterSetsInOrder(
                [
                    [
                        'include' => ['artists'],
                        'filter' => [
                            'id' => ['100', '101', '102'],
                        ],
                        'countryCode' => 'US',
                    ],
                    null,
                ],
                [
                    [
                        'include' => ['artists'],
                        'filter' => [
                            'id' => ['103'],
                        ],
                        'countryCode' => 'US',
                    ],
                    null,
                ],
            )
            ->willReturnOnConsecutiveCalls(
                $getTracksRequest1,
                $getTracksRequest2,
            );
        $responses[] = [
            $getTracksRequest1,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "100",
                      "type": "tracks",
                      "attributes": {
                        "title": "Track 1",
                        "isrc": "ISRC1",
                        "duration": "PT3M0S",
                        "copyright": {
                          "text": "Copyright 1"
                        },
                        "explicit": true,
                        "popularity": 0.05,
                        "accessType": "PUBLIC",
                        "availability": [
                          "STREAM",
                          "DJ"
                        ],
                        "mediaTags": [
                          "HIRES_LOSSLESS",
                          "LOSSLESS"
                        ],
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/track/100",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "spotlighted": false,
                        "createdAt": "2021-03-25T11:35:16Z"
                      },
                      "relationships": {
                        "artists": {
                          "data": [
                            {
                              "id": "200",
                              "type": "artists"
                            }
                          ],
                          "links": {
                            "self": "/tracks/100/relationships/artists?countryCode=US"
                          }
                        }
                      }
                    },
                    {
                      "id": "101",
                      "type": "tracks",
                      "attributes": {
                        "title": "Track 2",
                        "isrc": "ISRC2",
                        "duration": "PT4M0S",
                        "copyright": {
                          "text": "Copyright 2"
                        },
                        "explicit": true,
                        "popularity": 0.05,
                        "accessType": "PUBLIC",
                        "availability": [
                          "STREAM",
                          "DJ"
                        ],
                        "mediaTags": [
                          "HIRES_LOSSLESS",
                          "LOSSLESS"
                        ],
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/track/101",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "spotlighted": false,
                        "createdAt": "2021-03-25T11:35:16Z"
                      },
                      "relationships": {
                        "artists": {
                          "data": [
                            {
                              "id": "201",
                              "type": "artists"
                            }
                          ],
                          "links": {
                            "self": "/tracks/101/relationships/artists?countryCode=US"
                          }
                        }
                      }
                    },
                    {
                      "id": "102",
                      "type": "tracks",
                      "attributes": {
                        "title": "Track 3",
                        "isrc": "ISRC3",
                        "duration": "PT5M0S",
                        "copyright": {
                          "text": "Copyright 3"
                        },
                        "explicit": true,
                        "popularity": 0.05,
                        "accessType": "PUBLIC",
                        "availability": [
                          "STREAM",
                          "DJ"
                        ],
                        "mediaTags": [
                          "HIRES_LOSSLESS",
                          "LOSSLESS"
                        ],
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/track/102",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "spotlighted": false,
                        "createdAt": "2021-03-25T11:35:16Z"
                      },
                      "relationships": {
                        "artists": {
                          "data": [
                            {
                              "id": "202",
                              "type": "artists"
                            }
                          ],
                          "links": {
                            "self": "/tracks/102/relationships/artists?countryCode=US"
                          }
                        }
                      }
                    }
                  ],
                  "links": {
                    "self": "/tracks?filter%5Bid%5D=100%2C101%2C102&include=artists&countryCode=US"
                  },
                  "included": [
                    {
                      "id": "200",
                      "type": "artists",
                      "attributes": {
                        "name": "Artist 1",
                        "popularity": 0.5,
                        "numberOfFollowers": 500,
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/artist/200",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "ownerType": "LABEL"
                      }
                    },
                    {
                      "id": "201",
                      "type": "artists",
                      "attributes": {
                        "name": "Artist 2",
                        "popularity": 0.5,
                        "numberOfFollowers": 500,
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/artist/201",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "ownerType": "LABEL"
                      }
                    },
                    {
                      "id": "202",
                      "type": "artists",
                      "attributes": {
                        "name": "Artist 3",
                        "popularity": 0.5,
                        "numberOfFollowers": 500,
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/artist/202",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "ownerType": "LABEL"
                      }
                    }
                  ]
                }
                JSON
        ];
        $responses[] = [
            $getTracksRequest2,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "103",
                      "type": "tracks",
                      "attributes": {
                        "title": "Track 4",
                        "isrc": "ISRC4",
                        "duration": "PT6M0S",
                        "copyright": {
                          "text": "Copyright 4"
                        },
                        "explicit": true,
                        "popularity": 0.05,
                        "accessType": "PUBLIC",
                        "availability": [
                          "STREAM",
                          "DJ"
                        ],
                        "mediaTags": [
                          "HIRES_LOSSLESS",
                          "LOSSLESS"
                        ],
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/track/103",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "spotlighted": false,
                        "createdAt": "2021-03-25T11:35:16Z"
                      },
                      "relationships": {
                        "artists": {
                          "data": [
                            {
                              "id": "203",
                              "type": "artists"
                            },
                            {
                              "id": "204",
                              "type": "artists"
                            }
                          ],
                          "links": {
                            "self": "/tracks/103/relationships/artists?countryCode=US"
                          }
                        }
                      }
                    }
                  ],
                  "links": {
                    "self": "/tracks?filter%5Bid%5D=103&include=artists&countryCode=US"
                  },
                  "included": [
                    {
                      "id": "203",
                      "type": "artists",
                      "attributes": {
                        "name": "Artist 4",
                        "popularity": 0.5,
                        "numberOfFollowers": 500,
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/artist/203",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "ownerType": "LABEL"
                      }
                    },
                    {
                      "id": "204",
                      "type": "artists",
                      "attributes": {
                        "name": "Artist 5",
                        "popularity": 0.5,
                        "numberOfFollowers": 500,
                        "externalLinks": [
                          {
                            "href": "https://tidal.com/browse/artist/204",
                            "meta": {
                              "type": "TIDAL_SHARING"
                            }
                          }
                        ],
                        "ownerType": "LABEL"
                      }
                    }
                  ]
                }
                JSON
        ];

        $createPlaylistRequest1 = $this->createStub(RequestInterface::class);
        $createPlaylistRequest2 = $this->createStub(RequestInterface::class);
        $createPlaylistRequest3 = $this->createStub(RequestInterface::class);
        $createPlaylistRequest4 = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::exactly(4))
            ->method('createPlaylistRequest')
            ->withParameterSetsInOrder(
                [
                    "\u{1F464} Artist 2",
                    'Created by TidalArtistsSync',
                    'UNLISTED',
                    [
                        'countryCode' => 'US',
                    ]
                ],
                [
                    "\u{1F464} Artist 3",
                    'Created by TidalArtistsSync',
                    'UNLISTED',
                    [
                        'countryCode' => 'US',
                    ]
                ],
                [
                    "\u{1F464} Artist 4",
                    'Created by TidalArtistsSync',
                    'UNLISTED',
                    [
                        'countryCode' => 'US',
                    ]
                ],
                [
                    "\u{1F464} Artist 5",
                    'Created by TidalArtistsSync',
                    'UNLISTED',
                    [
                        'countryCode' => 'US',
                    ]
                ],
            )
            ->willReturnOnConsecutiveCalls(
                $createPlaylistRequest1,
                $createPlaylistRequest2,
                $createPlaylistRequest3,
                $createPlaylistRequest4,
            );
        $responses[] = [
            $createPlaylistRequest1,
            <<<'JSON'
                {
                  "data": {
                    "id": "25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4",
                    "type": "playlists",
                    "attributes": {
                      "name": "\ud83d\udc64 Artist 2",
                      "description": "Created by TidalArtistsSync",
                      "bounded": false,
                      "externalLinks": [
                        {
                          "href": "https://listen.tidal.com/playlist/25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4",
                          "meta": {
                            "type": "TIDAL_SHARING"
                          }
                        },
                        {
                          "href": "https://tidal.com/playlist/25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_ANDROID"
                          }
                        },
                        {
                          "href": "https://tidal.com/playlist/25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_IOS"
                          }
                        },
                        {
                          "href": "https://listen.tidal.com/playlist/25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_WEB"
                          }
                        }
                      ],
                      "createdAt": "2026-12-20T19:44:13.418704Z",
                      "lastModifiedAt": "2026-12-20T19:44:13.419448Z",
                      "accessType": "UNLISTED",
                      "playlistType": "USER",
                      "numberOfFollowers": 0
                    }
                  },
                  "links": {
                    "self": "/playlists/25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4"
                  }
                }
                JSON
        ];
        $responses[] = [
            $createPlaylistRequest2,
            <<<'JSON'
                {
                  "data": {
                    "id": "a246fb9d-d27d-4827-b4f3-1c8bcf8daacc",
                    "type": "playlists",
                    "attributes": {
                      "name": "\ud83d\udc64 Artist 3",
                      "description": "Created by TidalArtistsSync",
                      "bounded": false,
                      "externalLinks": [
                        {
                          "href": "https://listen.tidal.com/playlist/a246fb9d-d27d-4827-b4f3-1c8bcf8daacc",
                          "meta": {
                            "type": "TIDAL_SHARING"
                          }
                        },
                        {
                          "href": "https://tidal.com/playlist/a246fb9d-d27d-4827-b4f3-1c8bcf8daacc?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_ANDROID"
                          }
                        },
                        {
                          "href": "https://tidal.com/playlist/a246fb9d-d27d-4827-b4f3-1c8bcf8daacc?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_IOS"
                          }
                        },
                        {
                          "href": "https://listen.tidal.com/playlist/a246fb9d-d27d-4827-b4f3-1c8bcf8daacc?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_WEB"
                          }
                        }
                      ],
                      "createdAt": "2026-12-20T19:44:13.418704Z",
                      "lastModifiedAt": "2026-12-20T19:44:13.419448Z",
                      "accessType": "UNLISTED",
                      "playlistType": "USER",
                      "numberOfFollowers": 0
                    }
                  },
                  "links": {
                    "self": "/playlists/a246fb9d-d27d-4827-b4f3-1c8bcf8daacc"
                  }
                }
                JSON
        ];
        $responses[] = [
            $createPlaylistRequest3,
            <<<'JSON'
                {
                  "data": {
                    "id": "24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f",
                    "type": "playlists",
                    "attributes": {
                      "name": "\ud83d\udc64 Artist 4",
                      "description": "Created by TidalArtistsSync",
                      "bounded": false,
                      "externalLinks": [
                        {
                          "href": "https://listen.tidal.com/playlist/24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f",
                          "meta": {
                            "type": "TIDAL_SHARING"
                          }
                        },
                        {
                          "href": "https://tidal.com/playlist/24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_ANDROID"
                          }
                        },
                        {
                          "href": "https://tidal.com/playlist/24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_IOS"
                          }
                        },
                        {
                          "href": "https://listen.tidal.com/playlist/24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_WEB"
                          }
                        }
                      ],
                      "createdAt": "2026-12-20T19:44:13.418704Z",
                      "lastModifiedAt": "2026-12-20T19:44:13.419448Z",
                      "accessType": "UNLISTED",
                      "playlistType": "USER",
                      "numberOfFollowers": 0
                    }
                  },
                  "links": {
                    "self": "/playlists/24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f"
                  }
                }
                JSON
        ];
        $responses[] = [
            $createPlaylistRequest4,
            <<<'JSON'
                {
                  "data": {
                    "id": "e11c6f23-ff88-4c1c-bb26-5064fc12f6be",
                    "type": "playlists",
                    "attributes": {
                      "name": "\ud83d\udc64 Artist 5",
                      "description": "Created by TidalArtistsSync",
                      "bounded": false,
                      "externalLinks": [
                        {
                          "href": "https://listen.tidal.com/playlist/e11c6f23-ff88-4c1c-bb26-5064fc12f6be",
                          "meta": {
                            "type": "TIDAL_SHARING"
                          }
                        },
                        {
                          "href": "https://tidal.com/playlist/e11c6f23-ff88-4c1c-bb26-5064fc12f6be?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_ANDROID"
                          }
                        },
                        {
                          "href": "https://tidal.com/playlist/e11c6f23-ff88-4c1c-bb26-5064fc12f6be?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_IOS"
                          }
                        },
                        {
                          "href": "https://listen.tidal.com/playlist/e11c6f23-ff88-4c1c-bb26-5064fc12f6be?play=true",
                          "meta": {
                            "type": "TIDAL_AUTOPLAY_WEB"
                          }
                        }
                      ],
                      "createdAt": "2026-12-20T19:44:13.418704Z",
                      "lastModifiedAt": "2026-12-20T19:44:13.419448Z",
                      "accessType": "UNLISTED",
                      "playlistType": "USER",
                      "numberOfFollowers": 0
                    }
                  },
                  "links": {
                    "self": "/playlists/e11c6f23-ff88-4c1c-bb26-5064fc12f6be"
                  }
                }
                JSON
        ];

        $deletePlaylistRequest = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::once())
            ->method('deletePlaylistRequest')
            ->with('c5171890-c556-4b1e-bb9c-dc98efb820d6')
            ->willReturn($deletePlaylistRequest);
        $responses[] = [
            $createPlaylistRequest4,
            <<<'JSON'
                {
                  "links": {
                    "self": "/playlists/c5171890-c556-4b1e-bb9c-dc98efb820d6"
                  },
                  "meta": {}
                }
                JSON
        ];

        $removeItemsFromPlaylistRequest = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::once())
            ->method('removeItemsFromPlaylistRequest')
            ->with(
                '64dec150-3632-4ca0-9017-5f9f9ee3fcf3',
                [
                    [
                        'id' => '300',
                        'itemId' => 'fe35e8b0-9b75-4e21-a1ae-7b14728736c8',
                    ],
                    [
                        'id' => '301',
                        'itemId' => 'c841270d-8099-4a06-a9c0-f33c2a46f41b',
                    ],
                    [
                        'id' => '302',
                        'itemId' => '97fb1297-ad9d-465c-95fd-96c6be660710',
                    ],
                ],
            )
            ->willReturn($removeItemsFromPlaylistRequest);
        $responses[] = [
            $removeItemsFromPlaylistRequest,
            <<<'JSON'
                {
                  "links": {
                    "self": "/playlists/64dec150-3632-4ca0-9017-5f9f9ee3fcf3/relationships/items"
                  },
                  "meta": {}
                }
                JSON
        ];

        $addItemsToPlaylistRequest1 = $this->createStub(RequestInterface::class);
        $addItemsToPlaylistRequest2 = $this->createStub(RequestInterface::class);
        $addItemsToPlaylistRequest3 = $this->createStub(RequestInterface::class);
        $addItemsToPlaylistRequest4 = $this->createStub(RequestInterface::class);
        $tidalClient->expects(self::exactly(4))
            ->method('addItemsToPlaylistRequest')
            ->withParameterSetsInOrder(
                [
                    '25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4',
                    ['101'],
                    [
                        'countryCode' => 'US',
                    ]
                ],
                [
                    'a246fb9d-d27d-4827-b4f3-1c8bcf8daacc',
                    ['102'],
                    [
                        'countryCode' => 'US',
                    ]
                ],
                [
                    '24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f',
                    ['103'],
                    [
                        'countryCode' => 'US',
                    ]
                ],
                [
                    'e11c6f23-ff88-4c1c-bb26-5064fc12f6be',
                    ['103'],
                    [
                        'countryCode' => 'US',
                    ]
                ],
            )
            ->willReturnOnConsecutiveCalls(
                $addItemsToPlaylistRequest1,
                $addItemsToPlaylistRequest2,
                $addItemsToPlaylistRequest3,
                $addItemsToPlaylistRequest4,
            );
        $responses[] = [
            $addItemsToPlaylistRequest1,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "101",
                      "type": "tracks",
                      "meta": {
                        "itemId": "d1676ab5-d1d7-4cc2-9f9b-e5fb35828278",
                        "addedAt": "2026-12-20T20:04:01.129389Z"
                      }
                    }
                  ],
                  "links": {
                    "self": "/playlists/25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4/relationships/items"
                  },
                  "meta": {
                    "skipped": []
                  }
                }
                JSON
        ];
        $responses[] = [
            $addItemsToPlaylistRequest2,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "102",
                      "type": "tracks",
                      "meta": {
                        "itemId": "ec861526-6cb0-4f80-8bc9-4be8a04ed96f",
                        "addedAt": "2026-12-20T20:04:01.129389Z"
                      }
                    }
                  ],
                  "links": {
                    "self": "/playlists/a246fb9d-d27d-4827-b4f3-1c8bcf8daacc/relationships/items"
                  },
                  "meta": {
                    "skipped": []
                  }
                }
                JSON
        ];
        $responses[] = [
            $addItemsToPlaylistRequest3,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "103",
                      "type": "tracks",
                      "meta": {
                        "itemId": "32ce0cd4-57c1-4f89-96a7-8773c14475a1",
                        "addedAt": "2026-12-20T20:04:01.129389Z"
                      }
                    }
                  ],
                  "links": {
                    "self": "/playlists/24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f/relationships/items"
                  },
                  "meta": {
                    "skipped": []
                  }
                }
                JSON
        ];
        $responses[] = [
            $addItemsToPlaylistRequest4,
            <<<'JSON'
                {
                  "data": [
                    {
                      "id": "103",
                      "type": "tracks",
                      "meta": {
                        "itemId": "48697e73-0ede-490f-b22a-7ecd9c61d8cf",
                        "addedAt": "2026-12-20T20:04:01.129389Z"
                      }
                    }
                  ],
                  "links": {
                    "self": "/playlists/e11c6f23-ff88-4c1c-bb26-5064fc12f6be/relationships/items"
                  },
                  "meta": {
                    "skipped": []
                  }
                }
                JSON
        ];

        $tidalClient->method('getParsedResponse')
            ->willReturnMap(
                array_map(
                    fn(array $return) => [$return[0], json_decode($return[1], true, flags: JSON_THROW_ON_ERROR)],
                    $responses,
                )
            );

        $fileReaderWriter = $this->createMock(FileReaderWriter::class);
        $fileReaderWriter->expects(self::once())
            ->method('writeFile')
            ->with(
                '/dump.json',
                self::callback(
                    function (string $contents) {
                        self::assertArraysAreIdenticalIgnoringOrder(
                            [
                                'datetime' => '2026-12-20T23:08:00+00:00',
                                'lastModified' => '2026-12-10T23:01:27+00:00',
                                'playlists' => [
                                    [
                                        'name' => "\u{1F464} Artist 1",
                                        'id' => '64dec150-3632-4ca0-9017-5f9f9ee3fcf3',
                                        'totalTracksCount' => 4,
                                        'tracks' => [
                                            [
                                                'id' => '100',
                                                'itemIds' => ['64a42e10-c4fd-469b-a0ae-22316bfe33ea'],
                                            ],
                                            [
                                                'id' => '300',
                                                'itemIds' => ['fe35e8b0-9b75-4e21-a1ae-7b14728736c8'],
                                            ],
                                            [
                                                'id' => '301',
                                                'itemIds' => ['c841270d-8099-4a06-a9c0-f33c2a46f41b'],
                                            ],
                                            [
                                                'id' => '302',
                                                'itemIds' => ['97fb1297-ad9d-465c-95fd-96c6be660710'],
                                            ],
                                        ],
                                        'tracksAdditionQueue' => ['100'],
                                        'tracksRemovalQueue' => ['100', '300', '301', '302'],
                                    ],
                                    [
                                        'name' => "\u{1F464} Artist 6",
                                        'id' => 'c5171890-c556-4b1e-bb9c-dc98efb820d6',
                                        'totalTracksCount' => 1,
                                        'tracks' => [
                                            [
                                                'id' => '904',
                                                'itemIds' => ['19e1c9dd-ef09-4f62-8e18-780f961e3d6b'],
                                            ],
                                        ],
                                        'tracksAdditionQueue' => [],
                                        'tracksRemovalQueue' => ['904'],
                                    ],
                                    [
                                        'name' => "\u{1F464} Artist 2",
                                        'id' => '25b0cf7b-02fb-4086-b7e0-dee3c17bfcf4',
                                        'totalTracksCount' => 0,
                                        'tracks' => [],
                                        'tracksAdditionQueue' => ['101'],
                                        'tracksRemovalQueue' => [],
                                    ],
                                    [
                                        'name' => "\u{1F464} Artist 3",
                                        'id' => 'a246fb9d-d27d-4827-b4f3-1c8bcf8daacc',
                                        'totalTracksCount' => 0,
                                        'tracks' => [],
                                        'tracksAdditionQueue' => ['102'],
                                        'tracksRemovalQueue' => [],
                                    ],
                                    [
                                        'name' => "\u{1F464} Artist 4",
                                        'id' => '24a1bb4a-5af0-45aa-8bef-c7ab9447ee4f',
                                        'totalTracksCount' => 0,
                                        'tracks' => [],
                                        'tracksAdditionQueue' => ['103'],
                                        'tracksRemovalQueue' => [],
                                    ],
                                    [
                                        'name' => "\u{1F464} Artist 5",
                                        'id' => 'e11c6f23-ff88-4c1c-bb26-5064fc12f6be',
                                        'totalTracksCount' => 0,
                                        'tracks' => [],
                                        'tracksAdditionQueue' => ['103'],
                                        'tracksRemovalQueue' => [],
                                    ],
                                ]
                            ],
                            json_decode($contents, true, flags: JSON_THROW_ON_ERROR),
                        );

                        return true;
                    }
                )
            );

        $sync = new Sync(
            $tidalClient,
            $this->createStub(StreamLogger::class),
            new SyncContext(new DateTimeImmutable('2026-12-20T23:08:00Z')),
            'en-US',
            $fileReaderWriter,
            '/dump.json',
        );

        $sync->startSync();
    }
}
