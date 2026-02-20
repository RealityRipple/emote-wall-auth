# RealityRipple's Home-Made Emote Wall (Server-Side PHP)
The code to handle authentication for RealityRipple's Home-Made Emote Wall. This includes Twitch, YouTube, Kick, Trovo, and StreamElements OAuth2 refreshing, as well as a WebHook to Websocket converter for Kick and a GQL proxy for Trovo.

#### Supports
 * OAuth2 authentication for:
   * Twitch
   * YouTube
   * Kick
   * Trovo
 * OAuth2 refreshing for:
   * Twitch
   * YouTube
   * Kick
   * Trovo
   * StreamElements
 * Proxying for:
   * Kick WebHook Events
   * Trovo GQL Requests

## Configuration
The `data/` directory contains three example files - real instances of these files must be created and populated for use:
 - `addr.json` is a list of URLs used for the authentication and redirect process. Please only modify the `global` section from `example_addr.json` during configuration, as the other values are for API access, and should only be modified if an API is changed.
 - `auth.json` is a list of OAuth2 Client IDs, Secrets, and other private elements for Twitch, YouTube, Kick, Trovo, and StreamElements. 
   - Please note that a `kick_events` section under `twitch` exists for passing Kick WebHook events through WebSocket from `/html/k/hook.php` via an unused Twitch channel. The Emote Wall's source code, by default, uses `twitch.tv/KickEvent` for this purpose. If you wish to support this feature, you will need to create a dummy Twitch account of your own, populate these values with an appropriate App token, and keep it up-to-date manually. You will need to update your `EmoteWall.html` to replace `kickevent` with your own Twitch channel.
   - Please also note that due to the method in which the Emote Wall authenticates, Kick's `challenge` and `verifier` values are treated as constant. These should be calculated and set manually, and included in your `EmoteWall.html` (replacing the default `YFP8iBiBKukSUiDYUzVLhNrqCoqMjnY9isK2YhHN0mc=`).
 - `k.pub` is the public key from [Kick](https://docs.kick.com/events/webhook-security#kick-public-key), which can be updated automatically through a Cron job or similar regular task.

### Additional Considerations
 - Setting a manual `session.cookie_domain` for the return/redirect process may be suggested in some server setups.
 - Trovo's `gql.php` may require the HTTP `Authorization` header to be passed, rather than parsed by your server. Please ensure your webserver provides this header as `REDIRECT_HTTP_AUTHORIZATION`, or change the name using the `$AUTH_HEADER` variable.
 - Twitch's `helix.php` benefits from path redirection; requests can be sent with the path as a `p=` query parameter, but will look cleaner by using path redirection to send everything after `/helix/` to the file as that parameter.
