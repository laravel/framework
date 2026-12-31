# Release Notes for 13.x

## [Unreleased](https://github.com/laravel/framework/compare/v13.50.0...13.x)

## [v13.50.0](https://github.com/laravel/framework/compare/v13.49.0...v13.50.0) - 2026-12-29

* [13.x] Encrypt queued broadcast events that implement ShouldBeEncrypted by [@eafshary](https://github.com/eafshary) in https://github.com/laravel/framework/pull/63114
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/63115
* [13.x] Fix Cache::flexible() refresh on stores without lock support by [@skater4](https://github.com/skater4) in https://github.com/laravel/framework/pull/63112
* [13.x] Allow setting the application of the event dispatcher, console kernel and manager config by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63111
* [13.x] Fix invalid callable PHPDoc on eachSpread() by [@luqalefe](https://github.com/luqalefe) in https://github.com/laravel/framework/pull/63103
* [13.x] Hide model and enum class names in production 404 responses by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/63108
* [13.x] Fix date_equals rule with wildcard and escaped dot field parameters by [@haminh7036](https://github.com/haminh7036) in https://github.com/laravel/framework/pull/63105
* [13.x] Reconnect when MySQL connection is stuck on an unread result by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/63106
* [13.x] Fix LazyCollection::containsManyItems() silently ignoring its callback by [@luqalefe](https://github.com/luqalefe) in https://github.com/laravel/framework/pull/63102
* [13.x] Return `#[Refreshes]` columns from the update on Postgres and SQLite by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63101
* [13.x] Skip the merged casts cache for models without casts by [@lam0819](https://github.com/lam0819) in https://github.com/laravel/framework/pull/63099
* [13.x] Add setex to RETRYABLE_COMMANDS by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/63089
* [13.x] Bump Rector to 2.9.7, enable dead code, type declaration and privatization sets by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/63080
* [13.x] Include runtime in ScheduledBackgroundTaskFinished by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62981
* [13.x] Offload Vite's prefetch assets to a route by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/62973
* [13.x] Fix cursorPaginate() repeating rows when the query has an orWhere by [@m-negahi](https://github.com/m-negahi) in https://github.com/laravel/framework/pull/63096
* [13.x] Add PreventStaleDatabaseReads to the middleware priority list by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/63085
* [13.x] Encrypt queued broadcast notifications that implement ShouldBeEncrypted by [@eafshary](https://github.com/eafshary) in https://github.com/laravel/framework/pull/63116
* [13.x] Remove `updateReturning()` from the Eloquent builder by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63185
* [13.x] Speed up uniqueStrict for collections of nullable IDs by [@0x15f](https://github.com/0x15f) in https://github.com/laravel/framework/pull/63190
* [13.x] Build policy names as needed during policy discovery by [@0x15f](https://github.com/0x15f) in https://github.com/laravel/framework/pull/63189
* [13.x] Type ConcurrencyManager::driver() as the Driver contract by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/63179
* [13.x] Fix the callback type of `intersectAssocUsing()` by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/63176
* [13.x] Preserve generated column expressions with nested parentheses on SQLite by [@MohannadElemary](https://github.com/MohannadElemary) in https://github.com/laravel/framework/pull/63177
* [13.x] Fix the containsStrict() value type by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/63171
* [13.x] Fix slow Cache::many() on the database store by [@MohamedLamineTbal](https://github.com/MohamedLamineTbal) in https://github.com/laravel/framework/pull/63173
* [13.x] Add a command to generate an OPcache preload file by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63170
* [13.x] Clear remembered resolving callbacks when flushing the container by [@gigerIT](https://github.com/gigerIT) in https://github.com/laravel/framework/pull/63165
* [13.x] Fix Str case methods failing on invalid UTF-8 by [@JonPurvis](https://github.com/JonPurvis) in https://github.com/laravel/framework/pull/63164
* [13.x] Keep database connections open across test applications by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63162
* [13.x] Add `bootConsole()` hook for console-only provider booting by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/63191
* [13.x] Share container attribute checks between container instances by [@0x15f](https://github.com/0x15f) in https://github.com/laravel/framework/pull/63161
* [13.x] Skip the encrypted check for other casts by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63152
* [13.x] Speed up the model recursion guard by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63151
* [13.x] Include queue metrics in queue busy event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/63149
* [13.x] Remove the per-component PR auto-close workflows by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63143
* [13.x] Align package requirements with PHP 8.3 by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63138
* [13.x] Call the view creator without tap by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63137
* [13.x] Remember compiled view paths by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63135
* [13.x] Hide ignoredParameterNames from component views by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63134
* [13.x] Skip the wildcard check when none are registered by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63136
* [13.x] Skip Carbon math for integer delays by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63129
* [13.x] Parse validation rules once per attribute by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63125
* [13.x] Speed up model class attribute lookups by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/63122
* [13.x] Return early from `fill()` when there are no attributes by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63121
* [13.x] Only rewrite non-string casts in `ensureCastsAreStringValues()` by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63120
* [13.x] Cache whether each model class has `get…Attribute` and `set…Attribute` mutators by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63118
* [13.x] Split RouteUrlGenerator::formatParameters() into focused methods by [@matteo-palazzo](https://github.com/matteo-palazzo) in https://github.com/laravel/framework/pull/63142
* [13.x] Fix docblock return types in `Stringable` by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63195
* [13.x] Fix default-only inserts on models using #[Refreshes] by [@ardavanshamroshan](https://github.com/ardavanshamroshan) in https://github.com/laravel/framework/pull/63193
* [13.x] Fix root wildcard validation rules on integer keys by [@djberube](https://github.com/djberube) in https://github.com/laravel/framework/pull/63117
* [13.x] Opt in to Double for testing layer by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/62695
* Bump the github-actions group with 2 updates by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/63212
* [13.x] Compare rule names strictly in the validator by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/63221
* [13.x] Return JSON objects and arrays from MariaDB generated JSON columns by [@Rhaima96](https://github.com/Rhaima96) in https://github.com/laravel/framework/pull/63216
* [13.x] Store password hash in session when restoring a user from the remember cookie by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/63210
* [13.x] Read attributes directly when checking if they are dirty by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/63214
* [13.x] Fix HTML in mail notification subcopy translations by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/63208
* [13.x] Type mailable recipient properties as address lists by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63202
* [13.x] Infer non-null results for relationships with default models by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63205
* [13.x] Micro-optimize `parsePipestring` in pipeline helper by [@ghabriel25](https://github.com/ghabriel25) in https://github.com/laravel/framework/pull/63206
* [13.x] Declare set() on the Redis connection for facade docblocks by [@CicerBro](https://github.com/CicerBro) in https://github.com/laravel/framework/pull/63199
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/63222
* [13.x] Keep the order of the data for wildcard rules on arrays by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/63201
* [13.x] Fix `schedule:run` showing `DONE` for failed tasks by [@MohannadElemary](https://github.com/MohannadElemary) in https://github.com/laravel/framework/pull/63197
* [13.x] Fix dependent rules that read a child of an excluded attribute by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/63198
* [13.x] Fix CI - Reject emails with leading whitespace by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/63229
* [13.x] Use bootConsole() for console-only provider bootstrapping by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/63257
* [13.x] Do not report missing resource classes for JSON:API includes by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/63256
* [13.x] Only accept a single numeric `expires` value in signed URLs by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/63252
* [13.x] Pass resolved parameter names to signed URL `ignoreQuery` closures by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/63248
* [13.x] Type `$type` param for `NumberFormatter` by [@shaedrich](https://github.com/shaedrich) in https://github.com/laravel/framework/pull/63244
* [13.x] Redis connection set docblock command string union by [@shaedrich](https://github.com/shaedrich) in https://github.com/laravel/framework/pull/63242
* [13.x] Fix debounced jobs never running when max wait is long by [@bobbyiliev](https://github.com/bobbyiliev) in https://github.com/laravel/framework/pull/63247
* [13.x] Delete finished database jobs with a single query by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/63237
* [13.x] Do not sleep before stopping when the queue is empty by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/63236
* [13.x] Display array values in AssertableJson whereNot failure messages by [@gbretas](https://github.com/gbretas) in https://github.com/laravel/framework/pull/63235
* [13.x] Enable once() again after each test by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/63233
* [13.x] Fix the Collection mode() return type by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/63231
* [13.x] Accept any int or string key in Collection lookup docblocks by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/63225

## [v13.49.0](https://github.com/laravel/framework/compare/v13.48.0...v13.49.0) - 2026-12-22

* [12.x] Ignore the laravel/pint security advisory in Composer audit by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62940
* [12.x] Only match the query string in except and CORS path patterns when the pattern has one by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62939
* [12.x] Compare dates against wildcard fields as field values by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62929
* [12.x] Speed up Rule::forEach wildcard expansion on large arrays by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62907
* [12.x] Read signed URL `expires` from each raw query parameter by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62811
* [12.x] Group cached values in in_array validation by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62933
* [12.x] Backport DatabaseMigrationRefreshCommandTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62995
* Bump vite from 8.3.5 to 8.4.4 in /src/Illuminate/Foundation/resources/exceptions/renderer by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/62986
* [13.x] Use native array functions in `Arr::get()`, `Arr::has()`, `data_get()` and `data_has()` by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/62985
* [13.x] Fix BinaryCodec discarding nil UUID and zero ULID binary values by [@amazon-yu](https://github.com/amazon-yu) in https://github.com/laravel/framework/pull/62993
* [13.x] Preserve object defaults when merging component attributes by [@imsvidskiy](https://github.com/imsvidskiy) in https://github.com/laravel/framework/pull/62994
* [13.x] Preserve keys when saving unchanged enum array object by [@lleviathe](https://github.com/lleviathe) in https://github.com/laravel/framework/pull/62972
* [13.x] Avoid unnecessary HTML escaping for integer values by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63023
* [13.x] Reduce overhead when resolving route dependencies by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63022
* [13.x] Skip collection operations when controllers have no middleware exclusions by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63020
* [13.x] Avoid splitting middleware names without parameters when sorting by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63019
* [13.x] Reduce per-iteration overhead in Blade loops by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63018
* [13.x] Allow debounce max wait to be set with a property by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/63024
* [13.x] Reduce allocations in `Request::is()` and `Request::fullUrlIs()` by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63021
* [13.x] Avoid quadratic deduplication of integer keys when eager loading relations by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63017
* [13.x] Speed up primary attribute lookups for nested wildcard validation by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63016
* [13.x] Avoid repeatedly shifting unique values in Collection::duplicates() by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63015
* [13.x] Reduce allocations when resolving route middleware by [@nWidart](https://github.com/nWidart) in https://github.com/laravel/framework/pull/63013
* [13.x] Fix file validation bypass with non-empty input collisions on nested files by [@1batu](https://github.com/1batu) in https://github.com/laravel/framework/pull/63011
* [13.x] Match the given protocols literally in Str::isUrl() by [@codemaster844](https://github.com/codemaster844) in https://github.com/laravel/framework/pull/63010
* [13.x] Check the UUID format before its version in Str::isUuid() by [@codemaster844](https://github.com/codemaster844) in https://github.com/laravel/framework/pull/63009
* [13.x] Avoid Collection allocations in ComponentAttributeBag::merge() by [@lam0819](https://github.com/lam0819) in https://github.com/laravel/framework/pull/63006
* [13.x] Remove dead code, add types to tests and simplify code by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/63004
* [12.x] Sorting file serve URIs by [@finagin](https://github.com/finagin) in https://github.com/laravel/framework/pull/63000
* [13.x] Allow JsonResponse to implement Responsable by [@finagin](https://github.com/finagin) in https://github.com/laravel/framework/pull/63002
* [13.x] Speed up file session garbage collection by [@dunglas](https://github.com/dunglas) in https://github.com/laravel/framework/pull/62998
* [13.x] Cache constructor reflection in Container by [@dunglas](https://github.com/dunglas) in https://github.com/laravel/framework/pull/62997
* [13.x] Resolve inherited resource attributes by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/62982
* [13.x] Add Sleep::preventStraySleeping by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62987
* [13.x] Remove overrides that only call the parent by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63028
* [13.x] Skip helper calls for arrays in Collection construction and column wrapping by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63027
* [13.x] Fix `whereFullText()` with polish, esperanto and estonian on older PostgreSQL versions by [@imsvidskiy](https://github.com/imsvidskiy) in https://github.com/laravel/framework/pull/63025
* Bump softprops/action-gh-release from 3.0.5 to 3.0.6 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/63067
* [13.x] Cache discovered events across test applications by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63070
* [13.x] Check that a parallel worker's test database exists once a process by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63077
* [13.x] Only build terminable middleware when terminating the request by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63075
* [13.x] Skip the ignored timestamps check when no model is ignoring timestamps by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63074
* [13.x] Skip observing a model while it boots when it has no observer attributes by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63073
* [13.x] Remember which resolving callbacks apply to each abstract and class by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63071
* [12.x] Collapse leading slashes in URL::current() by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/63069
* [13.x] Collapse leading slashes in URL::current() by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/63068
* [13.x] Keep resolved class attributes across model reboots by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63064
* [13.x] Cache which typed before resolving callbacks apply to each abstract by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63062
* [13.x] Remove temp files created by blade() in tests by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/63058
* [13.x] Performance of `enum_value()` and `Connection::bindValues()` by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63055
* [13.x] Fix `Arr::sole()` PHPDoc callback type by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/63054
* [13.x] Cache NumberFormatter instances in Number by [@lam0819](https://github.com/lam0819) in https://github.com/laravel/framework/pull/63040
* [13.x] Fix `BelongsToMany` return types for methods that never load the pivot by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/63046
* [13.x] Cache resolved trait boot methods across model reboots by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63032
* [13.x] Deprecate duplicate method aliases by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63030
* [13.x] Register Rector rules applied in recent pull-requests by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62887
* [13.x] Merge 12.x into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/63094
* [13.x] Fix file session garbage collection failing when a file is already deleted by [@eafshary](https://github.com/eafshary) in https://github.com/laravel/framework/pull/63097
* [13.x] Retain fallback file visibility in the read-through disk by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/63095
* [13.x] Escape `@class`, `@style` and `@method` attribute values by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/63093
* [13.x] Escape action text in notification mail subcopy by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/63091
* [13.x] Return `#[Refreshes]` columns from the insert on Postgres and SQLite by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63076
* [13.x] Cache discovered console commands across test applications by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63065
* [13.x] Set the chaperoned inverse relation on models created through factory has() by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/63087
* [13.x] Reuse the merged casts array in `getCasts()` until it changes by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/63078
* [13.x] Fix file validation bypass with non-empty input field collisions by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62714

## [v13.48.0](https://github.com/laravel/framework/compare/v13.47.0...v13.48.0) - 2026-12-16

* [13.x] Adjust DatabaseMigrationRefreshCommandTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62977
* [13.x] Preserve placeholder case in missing_unless and present_unless messages by [@ozhantr](https://github.com/ozhantr) in https://github.com/laravel/framework/pull/62971
* [13.x] Restore automatic eager loading for unserialized collections by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62970
* [13.x] Prevent PHPUnit fail() from being swallowed in FailOnExceptionMiddlewareTest by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/62968
* [13.x] Restore the `buildRouteCacheFile()` parameter type for commands extending `route:cache` by [@imsvidskiy](https://github.com/imsvidskiy) in https://github.com/laravel/framework/pull/62967
* [13.x] Add native types to private methods, closures and tests by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62874
* [13.x] Return 404 instead of a HEAD-only 405 when the compiled route matcher finds no route by [@reidcardwell](https://github.com/reidcardwell) in https://github.com/laravel/framework/pull/62980

## [v13.47.0](https://github.com/laravel/framework/compare/v13.46.0...v13.47.0) - 2026-12-15

* [13.x] Use PHP 8.x syntax in small spots by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62846
* Only parse the connection name when creating the connection by [@barryvdh](https://github.com/barryvdh) in https://github.com/laravel/framework/pull/62862
* [13.x] Make MailFake conditionable by [@HasanurRahmanKabir](https://github.com/HasanurRahmanKabir) in https://github.com/laravel/framework/pull/62861
* [12.x] Fix exclude rules for array keys containing dots or asterisks by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62859
* [13.x] Fix exclude rules for array keys containing dots or asterisks by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62858
* [13.x] Fix route:cache type hint for CompiledRouteCollection by [@pavloskafritsas](https://github.com/pavloskafritsas) in https://github.com/laravel/framework/pull/62857
* [13.x] Add native types, promote properties and use ::class constants by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62852
* Optimize Collection unique() strict mode for string-only collections by [@jmarble](https://github.com/jmarble) in https://github.com/laravel/framework/pull/57501
* [13.x] Add native types to private methods and properties by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62879
* [13.x] Fix upsert skipping updated_at for keyed update values by [@jordinbrouwer](https://github.com/jordinbrouwer) in https://github.com/laravel/framework/pull/62876
* [13.x] Declare pipeline() and transaction() on the Redis connection for facade docblocks by [@mjmconvento](https://github.com/mjmconvento) in https://github.com/laravel/framework/pull/62875
* [13.x] Add return types to closures and arrow functions by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62866
* [13.x] Fix slow MariaDB column introspection by [@MohannadElemary](https://github.com/MohannadElemary) in https://github.com/laravel/framework/pull/62870
* [13.x] Dispatch UniqueJobSkipped for queued listeners by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62864
* [13.x] Return JSON objects and arrays from MariaDB JSON selectors by [@Rhaima96](https://github.com/Rhaima96) in https://github.com/laravel/framework/pull/62871
* [12.x] Backport short-form where operator fix  by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62883
* [13.x] Retry phpredis connection if its lost while connecting by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62904
* [13.x] Prefer the group controller's method over a global class of the same name by [@carlformigoni](https://github.com/carlformigoni) in https://github.com/laravel/framework/pull/62900
* [13.x] Avoid allocating an EncodedHtmlString and a closure in e() by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62894
* [13.x] Allow null in the resource registrar return docblocks by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62893
* [13.x] Bump `symfony/error-handler` minimum version by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62896
* [13.x] Wrap mail links at spaces instead of mid-word by [@cwray-tech](https://github.com/cwray-tech) in https://github.com/laravel/framework/pull/62889
* [13.x] Allow null in property docblocks that are reset to null by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62891
* [13.x] Refresh the retry until timestamp of queued listeners when retrying failed jobs by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62898
* docs: clarify Enumerable filter callback signature by [@GeovaneNogueira](https://github.com/GeovaneNogueira) in https://github.com/laravel/framework/pull/62888
* [13.x] Include the exception in the model violation callback property docblocks by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62892
* [13.x] Add return types to test methods by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62865
* [13.x] Report long running scheduled tasks once when they fail with a non-zero exit code by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62897
* [13.x] Fix the primary key and index types in the blueprint state docblocks by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62884
* [13.x] Skip class and enum cast checks for primitive casts in toArray() by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62885
* [13.x] Ignore Content-Type parameters when adding JSON errors to assertion failures by [@paulorccamargo](https://github.com/paulorccamargo) in https://github.com/laravel/framework/pull/62886
* Bump stefanzweifel/git-auto-commit-action from 7.2.1 to 7.3.1 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/62942
* [13.x] Keep relationships loaded for JSON:API includes out of resource attributes by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62937
* [13.x] Fix multiline string test on CRLF checkouts by [@farazkhan2000](https://github.com/farazkhan2000) in https://github.com/laravel/framework/pull/62934
* [13.x] Group cached values in in_array validation by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62932
* [13.x] Compare dates against wildcard fields as field values by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62928
* [13.x] Type filesystem listings as `list<string>` by [@spawnia](https://github.com/spawnia) in https://github.com/laravel/framework/pull/62948
* [13.x] Import compiler-optimised native functions by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/62914
* [13.x] Use PHP 8.x features: first-class callables, self::class, readonly properties by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62912
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/62951
* [13.x] Speed up Rule::forEach wildcard expansion on large arrays by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62908
* [13.x] Add `Bus::assertBatchedJob()` by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62950
* [13.x] Remove stale `dump-autoload` comment from `make:migration` by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/62906
* [13.x] Fix eachSpread() and mapSpread() on LazyCollection chunks by [@haminh7036](https://github.com/haminh7036) in https://github.com/laravel/framework/pull/62955
* [13.x] Fix CI type check by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62954
* Merge branch '12.x' into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62960
* [13.x] Bump StyleCI version to 8.3 by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62958
* [13.x] Use display width when sizing the alert box by [@eafshary](https://github.com/eafshary) in https://github.com/laravel/framework/pull/62963
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/62966
* [13.x] Flatten input keys in linear time when rejecting unknown fields by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62953
* [13.x] Allow FailOnException middleware to be used with queued notifications by [@coleshirley](https://github.com/coleshirley) in https://github.com/laravel/framework/pull/62957

## [v13.46.0](https://github.com/laravel/framework/compare/v13.45.0...v13.46.0) - 2026-12-08

* [12.x] Require SVG to be explicitly allowed for the dimensions rule by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62715
* [12.x] Parse backslashes in the URI authority like browsers by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62717
* [13.x] add Worker::reportUsing by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62712
* [13.x] add usingReadPdo by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62685
* Artisan route:list parameters by [@TullariS](https://github.com/TullariS) in https://github.com/laravel/framework/pull/62734
* [13.x] Create the config directory in `config:publish` by [@imsvidskiy](https://github.com/imsvidskiy) in https://github.com/laravel/framework/pull/62733
* [13.x] Fix LazyCollection::sole() with duplicate keys by [@malekkadri](https://github.com/malekkadri) in https://github.com/laravel/framework/pull/62731
* [13.x] Preserve keys in LazyCollection::select() by [@marcokoepfli](https://github.com/marcokoepfli) in https://github.com/laravel/framework/pull/62730
* [13.x] Fix the Mercure token audiences by [@dunglas](https://github.com/dunglas) in https://github.com/laravel/framework/pull/62729
* [13.x] Remove shadow tables from SQLite schema dumps made by newer sqlite3 shells by [@MElkmeshi](https://github.com/MElkmeshi) in https://github.com/laravel/framework/pull/62727
* [13.x] Report JSON columns as json in MariaDB schema introspection by [@Rhaima96](https://github.com/Rhaima96) in https://github.com/laravel/framework/pull/62724
* [13.x] Revert `Fix withoutMiddleware() not excluding middleware with parameters` by [@ghabriel25](https://github.com/ghabriel25) in https://github.com/laravel/framework/pull/62765
* Bump the github-actions group with 2 updates by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/62803
* [12.x] Rebuild redirect target from parsed components in `enforceSameOrigin()` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62802
* [13.x] Keep the value when `where()` is called with a null operator by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62807
* [tests] Remove [@param](https://github.com/param) tags that duplicate native types by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62798
* [tests] Put expected value first in assertions by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62797
* [dead-code] Remove [@var](https://github.com/var) tags that duplicate native property types by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62796
* [12.x] Ignore invalid X-Forwarded-Prefix values from trusted proxies by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62810
* [tests] Remove [@return](https://github.com/return) tags that duplicate native return types by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62799
* [13.x] Treat the second argument of short-form where helpers as the value by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62805
* [13.x] Give running migrations their own lines when verbose by [@MizouziE](https://github.com/MizouziE) in https://github.com/laravel/framework/pull/62808
* [13.x] Count `PendingCommand` expectations as assertions by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/62795
* [13.x] Allow an array or collection of callables in PendingRequest::stub() docblock by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/62793
* Fix Translator::choice() ignoring the locale list set by determineLocalesUsing() by [@mohamed-haroun](https://github.com/mohamed-haroun) in https://github.com/laravel/framework/pull/62790
* [13.x] Ignore Content-Type parameters when detecting JSON in assertValid / assertInvalid by [@Tomoya185-miyawaki](https://github.com/Tomoya185-miyawaki) in https://github.com/laravel/framework/pull/62789
* [13.x] Add PendingProcess::inheritStdio() by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/62779
* [dead-code] Remove [@return](https://github.com/return) tags that duplicate native return types next to {[@inheritdoc](https://github.com/inheritdoc)} by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62812
* [dead-code] Remove [@return](https://github.com/return) tags that duplicate native return types in Cache and Redis by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62813
* [dead-code] Remove [@return](https://github.com/return) tags that duplicate native return types in Foundation, Testing, Database and others by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62814
* [dead-code] Remove [@return](https://github.com/return) tags that duplicate native return types in Support, Http, Queue and others by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62815
* [13.x] Use display width when aligning task output by [@Tomoya185-miyawaki](https://github.com/Tomoya185-miyawaki) in https://github.com/laravel/framework/pull/62788
* [dead-code] Remove [@param](https://github.com/param) tags that duplicate native types in Database by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62816
* [13.x] Replace validation message placeholders in a single pass by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62762
* [dead-code] Remove [@param](https://github.com/param) tags that duplicate native types in Foundation by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62817
* [12.x] Replace validation message placeholders in a single pass by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62763
* [13.x] Fake Vite fonts in `withoutVite()` by [@bakerkretzmar](https://github.com/bakerkretzmar) in https://github.com/laravel/framework/pull/62760
* [13.x] Do not call global functions passed as a string to Collection::random() by [@romulano](https://github.com/romulano) in https://github.com/laravel/framework/pull/62819
* [13.x] Preserve closure defaults when merging component attributes by [@MohannadElemary](https://github.com/MohannadElemary) in https://github.com/laravel/framework/pull/62761
* [13.x] use write connection for hasTable by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62754
* [12.x] adjust update-changelog.yml version by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62739
* [13.x] Allow usage of `Uri` class in some places by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/62744
* [dead-code] Remove [@param](https://github.com/param) tags that duplicate native types in Routing, Http, Session, Cookie and View by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62823
* [dead-code] Remove [@param](https://github.com/param) tags that duplicate native types in Queue, Bus, Console and Process by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62824
* [dead-code] Remove [@param](https://github.com/param) tags that duplicate native types in Mail, Validation, Auth, Testing and others by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62825
* [13.x] Support PHP_CLI_SERVER_WORKERS with env reloading in artisan serve by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62747
* [13.x] Adjust test health-retries by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62738
* [13.x] Support insertOrIgnoreReturning() on MariaDB by [@Rhaima96](https://github.com/Rhaima96) in https://github.com/laravel/framework/pull/62748
* [dead-code] Remove [@param](https://github.com/param) tags that duplicate native types in Support, Cache and other core components by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62822
* [dead-code] Remove [@param](https://github.com/param) tags that duplicate native types in Contracts by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62826
* Merge branch '12.x' into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62834
* [13.x] Use null coalescing operator instead of null-check ternaries by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62840
* [13.x] Use ::class on objects instead of get_class() by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62839
* [13.x] Add bool, string and int return types to test doubles by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62836
* [13.x] Enable rules that remove `@param`, `@return` and `@var` tags duplicating native types by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62827
* [13.x] Use null coalescing assignment operator by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62844
* [13.x] Promote constructor-assigned properties by [@TomasVotruba](https://github.com/TomasVotruba) in https://github.com/laravel/framework/pull/62838

## [v13.45.0](https://github.com/laravel/framework/compare/v13.43.0...v13.45.0) - 2026-12-01

* [12.x] Skip mocked database manager when disconnecting connections on teardown by [@randyclassen](https://github.com/randyclassen) in https://github.com/laravel/framework/pull/62624
* [12.x] Send scheduled task output to the Laravel Cloud log socket by [@jradtilbrook](https://github.com/jradtilbrook) in https://github.com/laravel/framework/pull/62612
* [13.x] fix: notification tests returning strings from `via()` method by [@Roardom](https://github.com/Roardom) in https://github.com/laravel/framework/pull/62646
* [13.x] Resolve the context repository from the container in the process concurrency driver by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62645
* [13.x] Speed up initialization in `DatabaseTruncation` by [@KentarouTakeda](https://github.com/KentarouTakeda) in https://github.com/laravel/framework/pull/62647
* [13.x] Ignore nested array input in FormRequest models() by [@bsulyan](https://github.com/bsulyan) in https://github.com/laravel/framework/pull/62631
* [12.x] Fix TypeError in date comparison rules on non-date values by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/62630
* [12.x] Fix TypeError in validation rules on non-string values by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/62629
* [12.x] Validate MAC across all decryption keys by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/62628
* [13.x] Avoid unserializing closure twice  by [@rodrigopedra](https://github.com/rodrigopedra) in https://github.com/laravel/framework/pull/62627
* [13.x] add duration to MigrationEnded by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62605
* [13.x] Batch database cache writes and deletes by [@riasvdv](https://github.com/riasvdv) in https://github.com/laravel/framework/pull/62626
* [13.x] add peak memory usage to JobAttempted by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62678
* [13.x] Respect subdomains option in trustHosts() when no hosts are given by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62677
* [12.x] Use the line log formatter during the Cloud build and deploy phase by [@avosalmon](https://github.com/avosalmon) in https://github.com/laravel/framework/pull/62673
* [12.x] Improve consistency and performance of distinct validation rule by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62667
* [12.x] Speed up wildcard attribute lookups during validation by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62668
* [13.x] Improve consistency and performance of distinct validation rule by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62666
* [13.x] Recognize prerender requests in Request::prefetch() by [@emaia](https://github.com/emaia) in https://github.com/laravel/framework/pull/62665
* [13.x] Fix response compatibility with Symfony 8.2 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62654
* [13.x] Adjust ClearResetsCommand info output by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62657
* [13.x] Compare scalar values strictly in JSON Schema MatchesEnum rule by [@bsulyan](https://github.com/bsulyan) in https://github.com/laravel/framework/pull/62656
* [13.x] Remove Mockery from `PendingCommand` by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/62669
* [13.x] Don't capture the base application in ApplicationBuilder console / schedule callbacks by [@terrylinooo](https://github.com/terrylinooo) in https://github.com/laravel/framework/pull/62684
* [12.x] Fix `not_in` rule accepting numerically equal values and arrays by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62703
* [13.x] Fix `doesnt_contain` rule accepting typed values by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62704
* [13.x] Revert wildcard TrustProxies trusting all addresses by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62702
* [13.x] Make Request::isJson() case-insensitive by [@natsuki-engr](https://github.com/natsuki-engr) in https://github.com/laravel/framework/pull/62701
* Merge branch '12.x' into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62719
* [13.x] Require SVG to be explicitly allowed for the dimensions rule by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62716
* [13.x] Parse backslashes in the URI authority like browsers by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62718
* [13.x] Add false to PhpRedisConnection::transaction() return type by [@MimssoWin](https://github.com/MimssoWin) in https://github.com/laravel/framework/pull/62711
* [13.x] Fix incorrect read replica details in query exceptions by [@omaresmael](https://github.com/omaresmael) in https://github.com/laravel/framework/pull/62710
* [13.x] Use display width when aligning route:list output by [@Tomoya185-miyawaki](https://github.com/Tomoya185-miyawaki) in https://github.com/laravel/framework/pull/62709

## [v13.43.0](https://github.com/laravel/framework/compare/v13.42.0...v13.43.0) - 2026-11-17

* [12.x] Prevent escaping from bypassing protection by [@valorin](https://github.com/valorin) in https://github.com/laravel/framework/pull/62027
* [12.x] Cloud exceptions by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61934
* [12.x] Cloud exceptions improvements by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/62186
* [12.x] Fallback retrieving `expires` query string from `QUERY_STRING` header by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62349
* [12.x] Return each event's own expression and timezone from `schedule:list --json` by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/62358
* [12.x] Enforce valid email address comply with RFC 5321 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62347
* [12.x] Fix temporary signed URL expiration bypass via numeric query-fragment parameter smuggling by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62401
* [12.x] Fix nested sometimes validation rules are skipped when the value is `__missing__` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62402
* [12.x] Allows to retrieves `expires` from `$_SERVER['VAPOR_RAW_QUERY_STRING']` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62391
* [12.x] Fix not_regex passing when the pattern match fails by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62428
* [13.x] Fix not_regex passing when the pattern match fails by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62427
* [12.x] Compare fluent database rule `where()` values literally by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62426
* [13.x] Compare fluent database rule `where()` values literally by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62425
* [12.x] Use possessive quantifiers in decimal validation rule by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62421
* [13.x] Use possessive quantifiers in decimal validation rule by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62420
* [12.x] Fix XSS in debug page's "copy request URL" by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62418
* [12.x] Fix EncodedParameter being encoded again in numeric query parameters by [@ghabriel25](https://github.com/ghabriel25) in https://github.com/laravel/framework/pull/62417
* [13.x] Add isBlank() and isNotBlank() to Stringable by [@stevebauman](https://github.com/stevebauman) in https://github.com/laravel/framework/pull/62415
* [13.x] Fix ambiguous updated_at column when calling touch() on a query with joins by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/62412
* [12.x] Prevent array `expires` parameters from bypassing signed URL expiration by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/62411
* [13.x] Tweak release.sh by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62407
* [12.x] Fix `Arr::forget()` removing the wrong element by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/62410
* [13.x] Allow Windows separators for paths inside the running phar by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62413
* [13.x] Ensure WorkComand shows manually failed jobs as failed by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62377
* [12.x] Fix wildcard validation rules skipping empty array keys by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/62409
* Merge tag 'v12.72.0' into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62437
* [12.x] Compare integers and booleans as strings in the database presence verifier by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62448
* [13.x] Compare integers and booleans as strings in the database presence verifier by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62447
* [13.x] Speed up slow tests by [@JurianArie](https://github.com/JurianArie) in https://github.com/laravel/framework/pull/62443
* [13.x] Keep every where on the same column in exists and unique rules by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62442
* [13.x] Add `releaseUsingBackoff()` to `InteractsWithQueue` by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/62435
* [13.x] Add `#[RetryFor]` queue attribute by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/62434
* [13.x] Fix union cursor pagination when ordering by an aliased expression by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/62433
* [13.x] Cache more Model reflection bits by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62432
* [13.x] Fix DatabaseTransactionsManager::commit() return type by [@dhrupo](https://github.com/dhrupo) in https://github.com/laravel/framework/pull/62431
* [13.x] Fix PHP 8.5 deprecation when calling from() with a subquery and no alias by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/62430
* [13.x] Add RawTemplate for inline Blade components by [@JurianArie](https://github.com/JurianArie) in https://github.com/laravel/framework/pull/62419
* [13.x] Add withoutAffectingStickiness to Connection by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62465
* [13.x] Speed up wildcard attribute lookups during validation by [@Afcyy](https://github.com/Afcyy) in https://github.com/laravel/framework/pull/62464
* [12.x] Keep every where on the same column in exists and unique rules by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62463
* [13.x] Ignore extension-owned tables when dropping all tables on PostgreSQL by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62460
* [13.x] Keep every condition on the same column in string exists and unique rules by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62459
* [12.x] Render bound attributes of dynamic class components like the component tag by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62456
* [13.x] Render bound attributes of dynamic class components like the component tag by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62455
* [13.x] Mark laravel/horizon <5.47.0 as conflicting by [@agustingomes](https://github.com/agustingomes) in https://github.com/laravel/framework/pull/62449
* [13.x] Pipeline tagged Redis cache reads by [@0x15f](https://github.com/0x15f) in https://github.com/laravel/framework/pull/62451
* [12.x] Ignore extension-owned tables when dropping all tables on PostgreSQL by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62477
* [12.x] Keep every condition on the same column in string exists and unique rules by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62476
* Disconnect every database connection when the test environment is torn down by [@GromNaN](https://github.com/GromNaN) in https://github.com/laravel/framework/pull/62471
* [13.x] Validate dynamic component, slot, and attribute names by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62453
* [12.x] Validate dynamic component, slot, and attribute names by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62454
* [13.x] Retry idempotent Predis commands after losing the connection by [@besanek](https://github.com/besanek) in https://github.com/laravel/framework/pull/62406
* [13.x] Add JsonSchema::rules() to derive validation rules from a schema by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62355
* Run component splits and release tagging in GitHub Actions by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/62468
* [12.x] Fix deprecation when calling from() with a subquery and no alias by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62482
* Bump softprops/action-gh-release from 3.0.3 to 3.0.4 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/62497
* [13.x] Add del to RETRYABLE_COMMANDS by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62502
* [12.x] Add JsonSchema::rules() to derive validation rules from a schema by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62501
* [12.x] Fix Eloquent mass-assignment guard bypass via mutator attribute-name normalization mismatch by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62499
* [12.x] Prevent DoS in `Illuminate\JsonSchema\Deserializer` by bounding `$ref` chain depth by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62498
* [13.x] Support exclusiveMinimum and exclusiveMaximum in JsonSchema::rules() by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62496
* [12.x] Splitter workflow by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/62507
* [12.x] Disconnect database connections when the test environment is torn down by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62494
* [12.x] Log dropped Cloud events to stderr by [@jradtilbrook](https://github.com/jradtilbrook) in https://github.com/laravel/framework/pull/62493
* [12.x] Check Forge and Vapor environment variables instead of just `Host` values by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62484
* [13.x] Log dropped Cloud events to stderr by [@jradtilbrook](https://github.com/jradtilbrook) in https://github.com/laravel/framework/pull/62438
* [12.x] Preserve relation constraints when resolving attributes during noConstraints by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62483
* [13.x] Compare JSON Schema uniqueItems scalars strictly by [@raghavji2050](https://github.com/raghavji2050) in https://github.com/laravel/framework/pull/62495
* [12.x] Fix XSS in component attributes by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62503
* Compare user IDs as strings in broadcasting routes stub by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/62500
* [12.x] Updated split/release workflows by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/62513
* Merge branch '12.x' into 13.x  by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62520
* [13.x] Add AutoCompletePrompt fallback by [@imsvidskiy](https://github.com/imsvidskiy) in https://github.com/laravel/framework/pull/62522
* [13.x] Fix trans_choice ignoring conditions after " | " by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/62519
* [13.x] Fix file validation bypass with empty input field collisions by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62521
* [13.x] Fix withCasts() on relations not applying to Relation::create() by [@arielembeya223](https://github.com/arielembeya223) in https://github.com/laravel/framework/pull/62517

## [v13.42.0](https://github.com/laravel/framework/compare/v13.40.0...v13.42.0) - 2026-11-10

## [v13.40.0](https://github.com/laravel/framework/compare/v13.39.0...v13.40.0) - 2026-11-03

* [13.x] Fix Paginator::links() return type by [@dhrupo](https://github.com/dhrupo) in https://github.com/laravel/framework/pull/62226
* [13.x] Fix updating JSON paths with arrays and collections on MySQL and MariaDB by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62225
* [13.x] Use the write connection in BelongsToMany createOrFirst lookup by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62223
* [13.x] Drop check constraints when dropping columns on SQL Server by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62222
* [13.x] Centralize + improve tests for `InteractsWithData` by [@inxilpro](https://github.com/inxilpro) in https://github.com/laravel/framework/pull/62217
* [13.x] Fix Redis tagged cache flush blocking Redis when flushing many tags by [@MohannadElemary](https://github.com/MohannadElemary) in https://github.com/laravel/framework/pull/62215
* [13.x] Qualify dropped and renamed indexes with the table schema on PostgreSQL by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62213
* [13.x] Reconnect after losing the connection during a transaction by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62211
* [13.x] Add missing PostgreSQL full text languages by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62210
* [13.x] Add Queue::whenJobRunsLongerThan by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62141
* [13.x] Fix named arguments in Cookie::queue() by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62246
* [13.x] Fix ImageFile::default() returning a plain File rule by [@Marzaan](https://github.com/Marzaan) in https://github.com/laravel/framework/pull/62244
* [13.x] Fix pagination contracts render() return type by [@dhrupo](https://github.com/dhrupo) in https://github.com/laravel/framework/pull/62242
* [13.x] Fix SQL Server ignoring orderBy on update and delete with limit by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62239
* [13.x] Preserve error_get_last() for suppressed errors by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62228
* Prepare reusable development environments for Amp orbs by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/62231
* Allow `$middleware->replace()` to accept an array of replacements by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/62230
* [13.x] Show released jobs as released in queue:work output by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62180
* Add `$middleware->insertBefore()` and `$middleware->insertAfter()` helper methods by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/62261
* [13.x] Reconnect the Cloud log socket after a failed write by [@jamesdangercarpenter](https://github.com/jamesdangercarpenter) in https://github.com/laravel/framework/pull/62258
* [13.x] Dispatch `ScheduledTaskSkipped` when a task already ran on another server by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62256
* [13.x] Fix forceIndex() generating invalid SQL on SQLite for PRIMARY and multiple indexes by [@tharlei](https://github.com/tharlei) in https://github.com/laravel/framework/pull/62255
* [13.x] Add Schedule::whenTaskRunsLongerThan by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62233
* [13.x] Roll back to savepoint on concurrency errors in nested transactions by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62248
* [13.x] Fix `toResourceCollection()` on filtered collections by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62266
* Fix lazily loaded images not being freed until garbage collection by [@tamc](https://github.com/tamc) in https://github.com/laravel/framework/pull/62265
* Bump stefanzweifel/git-auto-commit-action from 7.2.0 to 7.2.1 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/62288
* KeyGenerateCommand: improve help message about '--show' by [@valerio-bozzolan](https://github.com/valerio-bozzolan) in https://github.com/laravel/framework/pull/62286
* [13.x] Record failed batch jobs when the model is missing by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62280
* [13.x] Fix broadcasting to multiple encrypted Pusher channels by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62279
* [13.x] Fix Str::remove() rejecting a Traversable subject by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/62278
* [13.x] Fix Str::substrCount() treating offset and length as bytes by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/62277
* [13.x] Fix `withExists()` and `loadExists()` on SQL Server by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62273
* [13.x] Fix `cursorPaginate()` columns on union queries with multiple orders by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62272
* [13.x] Fix [@param](https://github.com/param) types wider than the native parameter type by [@dhrupo](https://github.com/dhrupo) in https://github.com/laravel/framework/pull/62271
* [13.x] Detect QueryList.TerminateAll() as lost connection by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62270
* [13.x] Add a `strict` flag to `InteractsWithData` by [@inxilpro](https://github.com/inxilpro) in https://github.com/laravel/framework/pull/62254
* [13.x] database fundamentals to know if a read connection has catched up to a write connection by [@tpetry](https://github.com/tpetry) in https://github.com/laravel/framework/pull/62198
* [13.x] Fix CommandSignatureTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62295
* [13.x] Fix JSON:API resource collections wrapping plain objects by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/62299
* [13.x] Fix: Authenticate the Concurrency Process Result Envelope to Prevent Task Output Injection by [@Arr0way](https://github.com/Arr0way) in https://github.com/laravel/framework/pull/62297

## [v13.39.0](https://github.com/laravel/framework/compare/v13.38.0...v13.39.0) - 2026-10-27

* [13.x] Rebuild the phpredis client when a broken pipe surfaces as a warning by [@aleedhillon](https://github.com/aleedhillon) in https://github.com/laravel/framework/pull/62111
* [13.x] Resolve view namespace hints like view locations by [@fgilio](https://github.com/fgilio) in https://github.com/laravel/framework/pull/62005
* [13.x] feat(database): allow disabling primary key via #[Table(key: false)] by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/62113
* [13.x] add duration to JobAttempted event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62118
* [13.x] Write config, route and event cache files atomically by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62117
* [13.x] Fix database cache lock aborting the transaction on PostgreSQL by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62114
* Fix `assertSeeText('0')` silently passes for zero as string by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/62126
* [13.x] Fix incorrect docblocks by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62125
* [13.x] Don't let a job with a deleted model stop queue:retry by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62124
* [13.x] Fix the previous route leaking into 404 requests under Octane by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62123
* [13.x] Fix cache:prune-stale-tags with the phpredis SCAN_PREFIX option by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62122
* [13.x] Fix Http::batch() treating retry() and throw() failures as successes by [@mkantautas](https://github.com/mkantautas) in https://github.com/laravel/framework/pull/62120
* [13.x] Create `SessionGarbageCollectCommand` by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/62104
* Bump vite from 8.0.16 to 8.3.5 in /src/Illuminate/Foundation/resources/exceptions/renderer by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/62132
* [13.x] Add withoutDispatchingAfterResponses to BusFake by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62130
* [13.x] Fix pagination counts for grouped union queries by [@mkantautas](https://github.com/mkantautas) in https://github.com/laravel/framework/pull/62131
* [13.x] Fix simple paginator ignoring page name by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62128
* [13.x] Qualify pivot columns in wherePivot closures by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62137
* [13.x] Add `forceCreate` and `forceCreateQuietly` to `BelongsToMany` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62136
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/62140
* [13.x] remember token is nullable by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/62105
* [13.x] Fix dimensions of JXL images by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62151
* [13.x] Fix latest() and oldest() with a join from a subquery by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62149
* [13.x] Register the session:garbage-collect command by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62150
* [13.x] Ensure `_error_bag` input is a string in `Handler::invalid()` by [@manavu](https://github.com/manavu) in https://github.com/laravel/framework/pull/62147
* [13.x] Cloud exceptions follow-ups by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/62142
* [13.x] Don't fail database queue jobs on concurrency errors while reserving by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62145
* [13.x] Fix N+1 queries on JSON:API resource collection includes by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62152
* [13.x] Fix once() returning a cached value for a different object by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62121
* [13.x] Fix Rule::anyOf() passing associative arrays against plain rule lists by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62171
* [13.x] Fix withoutMiddleware() not excluding middleware with parameters by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62166
* [13.x] Block phar:// stream wrapper in Filesystem::exists() and isFile() by [@AsahiSoftWareEngineer](https://github.com/AsahiSoftWareEngineer) in https://github.com/laravel/framework/pull/62164
* [13.x] Embed images once in markdown notifications by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62163
* [13.x] Fake `html()` and `plain()` on `MailFake` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62162
* [12.x] Test `SessionGuard::user()` with recaller cookie that has an empty remember token by [@crynobone](https://github.com/crynobone) with [@Copilot](https://github.com/Copilot) in https://github.com/laravel/framework/pull/62156
* [13.x] Fix restoreOrCreate() and createOrRestore() on relations by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62146
* [13.x] ensure sync queue passes duration too by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62155
* Bump RedCrafter07/release-notes-action from 1.0.1 to 1.0.2 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/62196
* [13.x] Roll back all transaction levels after each test in `RefreshDatabase` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62194
* [13.x] Fix `Request::route()` return type when no route is resolved by [@yoannblot](https://github.com/yoannblot) in https://github.com/laravel/framework/pull/62191
* [13.x] Convert the down --retry datetime to GMT by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62190
* [13.x] Cloud exceptions improvements by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/62189
* [13.x] Fix `illuminate/bus` fatal error without `illuminate/queue` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62182
* [13.x] Add size methods to the array rule builder by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/62179
* [13.x] Fix `distinct:ignore_case` throwing on values that are not valid UTF-8 by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/62178
* [13.x] Use the CI MySQL port in `ApiAuthenticationWithEloquentTest` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62176
* [13.x] Throw on unencodable JSON path values by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62175
* [13.x] Allow reading files from the running phar by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62174
* [13.x] Fail schedule:interrupt when interruption polling is disabled by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62183
* Fix queue:retry with non-scalar failed job ids by [@GromNaN](https://github.com/GromNaN) in https://github.com/laravel/framework/pull/62208
* [13.x] Roll back transactions manager when commit fails by [@pawell67](https://github.com/pawell67) in https://github.com/laravel/framework/pull/62206
* [13.x] Fix creating models with #[Table(key: false)] by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62205
* [13.x] Throw on unencodable JSON in object casts by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62203
* [13.x] Add restoreOrCreate() and createOrRestore() to through relations by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62204
* [13.x] Add `WithoutMigrationEvents` attribute by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62201
* [13.x] Support exit code and exception fake shorthands when starting processes by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62200
* [13.x] Fix install:broadcasting skipping app.jsx and app.js by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62202

## [v13.38.0](https://github.com/laravel/framework/compare/v13.37.0...v13.38.0) - 2026-10-20

* [13.x] Allow float values in Unique `where` rule by [@sertxudev](https://github.com/sertxudev) in https://github.com/laravel/framework/pull/62059
* [13.x] Remove dead `until` higher order collection proxy by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62057
* [13.x] Fix ofMany() alias inside closures by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62051
* [13.x] Fix existence and aggregate queries on self-referencing one-of-many relations by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62043
* [13.x] Support CountCrashesAsExceptions on queued listeners, mailables and notifications by [@Taldres](https://github.com/Taldres) in https://github.com/laravel/framework/pull/62048
* [13.x] Make health route compatible with route caching across machines by [@percymamedy](https://github.com/percymamedy) in https://github.com/laravel/framework/pull/62049
* [13.x] Restore the namespaced Cloud logging formatter by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62068
* [13.x] Run the Memcached cache lock and tagged cache integration tests by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62069
* [13.x] Fix `mode()` returning truncated values for floats by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62063
* [13.x] Reset `NotificationFailed` flag before each channel send by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62074
* [13.x] Respect child `#[Connection]` attribute over inherited `$connection` property by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62065
* [13.x] Fix `whereBetween` and `whereNotBetween` with collection bounds by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62062
* [13.x] Fix altering SQLite tables with a foreign key to a table name that needs quoting by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/62084
* [13.x] Fix clone() on relations by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62081
* [13.x] Release the unique lock when dispatching a scheduled job fails by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/62083
* [13.x] Fix incorrect docblocks by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62097
* [13.x] Fix PHPStan error when passing a closure to PendingBatch::allowFailures() by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62096
* [13.x] Remove unused imports by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62087
* [13.x] Free the previous chunk in `lazy()` and `lazyById()` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62086
* [13.x] Add PreventStaleDatabaseReads middleware by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62078
* [13.x] Dispatch UniqueJobSkipped when a unique broadcast event is skipped by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62077
* [13.x] Remove dead test files by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62101
* [13.x] Fix TypeError in date comparison rules on non-date values by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/62103
* [13.x] Fix incorrect docblocks by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62100
* [13.x] add usingWritePdo to Connection by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/62099

## [v13.37.0](https://github.com/laravel/framework/compare/v13.36.0...v13.37.0) - 2026-10-16

* [13.x] Fix race condition with jobs using both `onOneServer()` and `withoutOverlapping()` by [@tanerkay](https://github.com/tanerkay) in https://github.com/laravel/framework/pull/62007
* [13.x] Respect faked Sleep in limiter block() timeout by [@grzegorczykp](https://github.com/grzegorczykp) in https://github.com/laravel/framework/pull/62017
* [13.x] Improve getForeignKeys performance on MariaDB/MySQL on servers with many databases by [@RMJTromp](https://github.com/RMJTromp) in https://github.com/laravel/framework/pull/62014
* [13.x] Release the unique lock when pushing a job to the queue fails by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/62010
* [13.x] Fix `has()` and `withCount()` on self-referencing one-of-many relations by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/62009
* [13.x] Fix `whereBelongsTo()` and `whereAttachedTo()` collection types by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62002
* [13.x] Add `--queue` option in queue:failed by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61971
* [13.x] Add runtime to ScheduledTaskFailed by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61970
* [13.x] Avoid creating extra model instances in Eloquent `cursor()` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62001
* [13.x] Fix N+1 queries when including nested JSON:API relationships by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62000
* [13.x] Fix incrementOrCreate() on through relations by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61997
* [13.x] Fix `restore()` failing on soft delete queries with joins by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61998
* [13.x] Fix Eloquent Collection `findOrFail()` with a model instance by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61999
* [13.x] Add generic return type to `InvokableComponentVariable` by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/62018
* [13.x] Add detect_mime_type_using_path option to SFTP and FTP disks by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61972
* [13.x] Allow queue:forget to accept multiple IDs by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61901
* [13.x] Fix mergeWhen() in JSON:API resource attributes by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62023
* [13.x] Qualify the default `latest()` and `oldest()` column on queries with joins by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62024
* [13.x] Release unique queued listener locks in Queue::fake() by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/62025
* [13.x] Add JPEG XL (JXL) support to the Image API by [@rjsamra](https://github.com/rjsamra) in https://github.com/laravel/framework/pull/62019
* [13.x] Use the intermediate table alias in self-referencing `HasOneThrough` one-of-many existence queries by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62040
* [13.x] Support selecting columns in withWhereHas() with a callback by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62039
* [13.x] Qualify attribute columns in through relation firstOrNew(), firstOrCreate() and createOrFirst() by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/62038
* [13.x] Allow RedirectResponse to implement Responsable by [@finagin](https://github.com/finagin) in https://github.com/laravel/framework/pull/62036
* [13.x] Fix `encrypted:object` and `encrypted:collection` casts always being dirty by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/62032
* [13.x] Add strict option to Rule::numeric() by [@lorenzolosa](https://github.com/lorenzolosa) in https://github.com/laravel/framework/pull/62031
* [13.x] Fix `DynamoDbStore::many()` returning values under the wrong keys for numeric keys by [@sajjadhossainshohag](https://github.com/sajjadhossainshohag) in https://github.com/laravel/framework/pull/62029
* [13.x] Add Stringable to the parameter types in Rule::when() and Rule::unless() by [@lorenzolosa](https://github.com/lorenzolosa) in https://github.com/laravel/framework/pull/62030
* [13.x] Fix cached `Attribute` accessors returning stale values after setting the attribute by [@sajjadhossainshohag](https://github.com/sajjadhossainshohag) in https://github.com/laravel/framework/pull/62035
* [13.x] Don't report skipped migrations as pending in migrate:status by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61989
* [13.x] Suppress teardown warnings when disconnecting dead connections by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/62042
* [13.x] Release the unique lock when pushing a queued listener fails by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/62045
* [13.x] Improve exception reporting by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/62047

## [v13.36.0](https://github.com/laravel/framework/compare/v13.35.0...v13.36.0) - 2026-10-13

* [12.x] Make the worker timed out exit code reachable by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/61623
* [12.x] Support named S3 credential providers and Cloud IAM disks by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/61757
* [12.x] Address query issues by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61838
* [12.x] Backport EncodedParameter from #61610 by [@mahdyaralipor](https://github.com/mahdyaralipor) in https://github.com/laravel/framework/pull/61871
* [12.x] Generate different cache file based on configured `$echoFormat` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61822
* [13.x] Add background connection to the default queue config by [@svidskiy](https://github.com/svidskiy) in https://github.com/laravel/framework/pull/61917
* [13.x] Allow queue workers to flush sticky connections between jobs by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61915
* [13.x] Allow null in TestResponse::$streamedContent docblock by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/61914
* [13.x] Support `DeleteWhenMissingModels` and `FailOnTimeout` on queued mailables by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61899
* [13.x] Rebuild the phpredis client when no cluster node is reachable by [@cwang22](https://github.com/cwang22) in https://github.com/laravel/framework/pull/61911
* [13.x] Include connection in queue:work --json paused and resumed output by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61896
* Fix memory leak in test suites caused by Prompts by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61872
* [13.x] Fix Notification::locale() being ignored after a notification was sent by [@Taldres](https://github.com/Taldres) in https://github.com/laravel/framework/pull/61904
* [13.x] Resolve morph map aliases in `constrain()`, `morphWith()` and `loadMorph()` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61898
* [13.x] Recognize PgBouncer SSL EOF failover errors as lost connections by [@0x15f](https://github.com/0x15f) in https://github.com/laravel/framework/pull/61918
* [13.x] Include queue and connection in queue:work --json stop output by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61858
* [13.x] Keep the console kernel's own commands on the kernel instance by [@bert-w](https://github.com/bert-w) in https://github.com/laravel/framework/pull/61931
* [13.x] Preserve numeric keys in JSON translation files loaded by `FileLoader` by [@sajjadhossainshohag](https://github.com/sajjadhossainshohag) in https://github.com/laravel/framework/pull/61925
* Fix Number::pairs() dropping the upper bound when it starts a new pair by [@abdulmajidcse](https://github.com/abdulmajidcse) in https://github.com/laravel/framework/pull/61921
* [13.x] Fix failover and roundrobin mailers ignoring `retry_after` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61927
* [13.x] Fix eventStream() messages containing line breaks by [@sajjadhossainshohag](https://github.com/sajjadhossainshohag) in https://github.com/laravel/framework/pull/61923
* Prevent escaping from bypassing protection by [@valorin](https://github.com/valorin) in https://github.com/laravel/framework/pull/61755
* [13.x] add IsVitess() and olap() to MySqlConnection by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61932
* [13.x] Add validation rule builders for remaining validation rules by [@ericmp33](https://github.com/ericmp33) in https://github.com/laravel/framework/pull/61833
* [13.x] Release persistent phpredis socket before rebuilding client by [@0x15f](https://github.com/0x15f) in https://github.com/laravel/framework/pull/61919
* [13.x] Supports `phpstan/phpstan:2.3.1` by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/61939
* [13.x] Fix touch() query generation on HasOneOrManyThrough relations by [@HamidRezaLS](https://github.com/HamidRezaLS) in https://github.com/laravel/framework/pull/61942
* [13.x] Fix reference cycle from MorphTo soft delete constraints by [@babrmonta](https://github.com/babrmonta) in https://github.com/laravel/framework/pull/61944
* [13.x] Adjust Worker to not call the killback twice by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61940
* [13.x] Fix `Context::pop()` throwing the wrong exception for missing keys by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61936
* [13.x] Improve BelongsToMany collection return types by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/61954
* [13.x] Make `Schema::getColumn()` case insensitive by [@svidskiy](https://github.com/svidskiy) in https://github.com/laravel/framework/pull/61967
* [13.x] Fix JSON path updates being lost after reading an Attribute accessor by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61962
* [13.x] Fix `Notification::locale()` being applied to later notifications by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61959
* [13.x] Restore short-circuiting in Arr::first() for iterables by [@DirkHoffman](https://github.com/DirkHoffman) in https://github.com/laravel/framework/pull/61957
* [13.x] Batch Redis queue notification pushes by [@hectorgrecco](https://github.com/hectorgrecco) in https://github.com/laravel/framework/pull/61965
* [13.x] Repeat less in `setTrustedProxyIpAddresses()` by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/61963
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61969
* [13.x] Remove duplicate and unused code from the View tests by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61976
* [13.x] Fix scheduled callbacks rethrowing a previous exception on later runs by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61973
* [13.x] Fix unique queued listener locks not being released when the transaction is rolled back by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61974
* Bump the github-actions group with 3 updates by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/61990
* [13.x] Adjust UniqueJobTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61985
* [13.x] fix(broadcasting): recognize UniqueFor attributes on events by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61981
* [13.x] Fix sub-second process timeouts given as a CarbonInterval by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61979
* [13.x] Fix the FrankenPHP Mercure hub in the CLI and broadcast Mercure events synchronously by default by [@dunglas](https://github.com/dunglas) in https://github.com/laravel/framework/pull/61977
* [13.x] Prevent recursive reconnects while a connection is reconnecting by [@virtualtear](https://github.com/virtualtear) in https://github.com/laravel/framework/pull/61995
* [13.x] Skip contextual binding lookup when none are registered by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61993
* [13.x] Fix extra attributes skipping casts when incrementing or decrementing a model by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61991

## [v13.35.0](https://github.com/laravel/framework/compare/v13.34.0...v13.35.0) - 2026-10-06

* [13.x] Allow fake assertions to accept an array of properties by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61770
* [13.x] Support percentages for queue:work --memory by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61753
* [13.x] Let long-running scheduled commands see schedule:interrupt by [@cyppe](https://github.com/cyppe) in https://github.com/laravel/framework/pull/61764
* [13.x] Make the parallel compiled view callbacks tolerate a concurrent run by [@joshdaugherty](https://github.com/joshdaugherty) in https://github.com/laravel/framework/pull/61786
* [13.x] Add markdown() method to the response factory by [@Ashot1995](https://github.com/Ashot1995) in https://github.com/laravel/framework/pull/61800
* [13.x] Add `onOneServer` to the `schedule:list --json` output by [@MizouziE](https://github.com/MizouziE) in https://github.com/laravel/framework/pull/61798
* [13.x] Add `lazy_root_creation` configuration option for `local` disks by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/61799
* [13.x] Test Improvements by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61790
* Exception enhancements by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61791
* [13.x] Add Schedule::alwaysOnOneServer(); by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61789
* [13.x] add test for notifyJobOfSignal SIGALRM by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61787
* [13.x] Optimize Str::finish and Str::start by [@HamidRezaLS](https://github.com/HamidRezaLS) in https://github.com/laravel/framework/pull/61803
* [13.x] Fix reference cycle from PendingRequest::throw() default callback by [@andrewnabors](https://github.com/andrewnabors) in https://github.com/laravel/framework/pull/61802
* [13.x] Fix Memcached lock isLocked() on a free lock by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/61801
* [13.x] Add QUERY route method support by [@joelbutcher](https://github.com/joelbutcher) in https://github.com/laravel/framework/pull/61797
* [13.x] Fix DatabaseRule where() and whereNot() losing false values by [@sajjadhossainshohag](https://github.com/sajjadhossainshohag) in https://github.com/laravel/framework/pull/61796
* [13.x] Fix duration helpers truncating float values by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61825
* [13.x] Release unique job locks in `Queue::fakeFor()` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61824
* [13.x] Fix `forceCreate()` ignoring `withAttributes()` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61823
* [13.x] Fix `has()` and `withCount()` on `HasOneThrough` one-of-many relations by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61818
* [13.x] Accept null password in hashPasswordForCookie by [@troioi-vn](https://github.com/troioi-vn) in https://github.com/laravel/framework/pull/61817
* [13.x] Fix `chunkById()` and `lazyById()` looping forever on models with a cast primary key by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61816
* [13.x] Fix custom MorphPivot not touching owners on detach by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/61812
* [13.x] Fix collapse(), collapseWithKeys() and flatten() dropping lazy collections by [@ahmadreza-fatemikia](https://github.com/ahmadreza-fatemikia) in https://github.com/laravel/framework/pull/61811
* [13.x] Fix DB::setDefaultConnection() storing enums in the configuration by [@ahmadreza-fatemikia](https://github.com/ahmadreza-fatemikia) in https://github.com/laravel/framework/pull/61810
* [13.x] normalize queue in SQS bulk method by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61828
* [13.x] Fix `HasOneThrough::is()` comparing the wrong keys by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61827
* [13.x] Fix inherited queue attributes being ignored when the child uses Queueable by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61826
* [13.x] Fix JSON path updates on `AsEncryptedArrayObject` and `AsEncryptedCollection` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61834
* Fix root route matching with route cache when served from a subdirectory by [@Simon0Harms](https://github.com/Simon0Harms) in https://github.com/laravel/framework/pull/61794
* Address query issues by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61837
* [13.x] Document enum support for disk in `copyToDisk()` and `moveToDisk()` by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/61867
* [13.x] Skip building a query in loadMissing() when no relations are given by [@MAboyadak](https://github.com/MAboyadak) in https://github.com/laravel/framework/pull/61869
* [13.x] Accept enums in `FilesystemManager::set()`, `forgetDisk()` and `purge()` by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/61868
* [13.x] Fix parallel testing with PHPUnit 13.4 by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/61859
* [13.x] Fix `AsHtmlString` attributes serializing to an empty object by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61854
* [13.x] Fix `whereJsonOverlaps()` with a JSON path on MySQL by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61853
* [13.x] Fix reference cycle from Mailable headers() and priority() callbacks by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61863
* [13.x] Fix `findOrNew()` and `chunkMap()` on HasManyThrough and BelongsToMany by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61855
* [13.x] Fix `incrementOrCreate()` not setting the foreign key on relations by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61849
* [13.x] Fix `loadMissing()` with nested relations on mixed `morphTo` models by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61845
* [13.x] Fix Eloquent Collection findOrFail() with a collection of ids by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61844
* [13.x] Fix `cursorPaginate()` losing union select and join bindings by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61841
* [13.x] Fix docblocks of `logoutOtherDevices` method by [@imanghafoori1](https://github.com/imanghafoori1) in https://github.com/laravel/framework/pull/61877
* [13.x] Fix JSON path updates discarding unsaved changes on cast objects by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61847
* [13.x ] `never` return type for `failedBasicResponse` method by [@imanghafoori1](https://github.com/imanghafoori1) in https://github.com/laravel/framework/pull/61887
* [13.x] Fix downloads crashing on filenames with no ASCII equivalent by [@jhm-ciberman](https://github.com/jhm-ciberman) in https://github.com/laravel/framework/pull/61888
* [13.x] Qualify eager loaded columns on through and one-of-many relations by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61885
* [13.x] Fix recycled models leaking into later calls on the same factory by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61884
* [13.x] Fake the pwnedpasswords API in ValidationPasswordRuleTest::testMessagesOrder by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61880
* [13.x] Fix `morphTo()->withTrashed()` being ignored by `has()` and `whereHasMorph()` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61846
* [13.x] Fix `incrementOrCreate()` ignoring extra attributes when creating by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61878
* [13.x] Fix undefined array key in GenericUser::getAuthPassword() for users without a password by [@tommie1001](https://github.com/tommie1001) in https://github.com/laravel/framework/pull/61876
* [13.x] Database test improvements by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/61819
* [13.x] Port `defaults()` via opt-in trait by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/61813
* Bump source-map-js from 1.2.1 to 1.2.2 in /src/Illuminate/Foundation/resources/exceptions/renderer by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/61889
* [13.x] Fix `schedule:list` timezone conversion when the next runs straddle a DST change by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/61894
* [13.x] Don't expand URL templates without URL parameters by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61893
* [13.x] Ignore _token and _method when failing on unknown fields by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61891
* [13.x] Fix `withCasts()` on a cloned query changing the casts of the original query by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61883

## [v13.34.0](https://github.com/laravel/framework/compare/v13.33.0...v13.34.0) - 2026-09-29

* [13.x] Include duration in JobProcessed event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61672
* [13.x] Notify job when a timeout is going to occur by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61651
* [13.x] Add --queue option to queue:flush by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61630
* Allow null in docblocks to match existing code by [@miclf](https://github.com/miclf) in https://github.com/laravel/framework/pull/61679
* [13.x] Support LazyCollection values in between clauses by [@vikas-kushwaha-dev](https://github.com/vikas-kushwaha-dev) in https://github.com/laravel/framework/pull/61678
* [13.x] Sync refreshed attributes to original state after increment / decrement by [@ilhammmaulana](https://github.com/ilhammmaulana) in https://github.com/laravel/framework/pull/61680
* [13.x] Fix `Number::parseInt()` returning false for values above 32-bit range by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61691
* [13.x] Fix `PhpRedisLock::refresh()` when phpredis serialization is enabled by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61690
* [13.x] Fix Collection::mode() returning values not present in the data when nulls exist by [@MoZayedSaeid](https://github.com/MoZayedSaeid) in https://github.com/laravel/framework/pull/61686
* [13.x] Adjust some worker docblocks by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61683
* [13.x] Respect the relation's owner key in whereMorphedTo / whereNotMorphedTo by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/61712
* Enforce morph map on read side of polymorphic relations by [@paulinevos](https://github.com/paulinevos) in https://github.com/laravel/framework/pull/61711
* [13.x] Display error in `queue:restart` when worker isn't restartable by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61706
* [13.x] Test Improvements by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61697
* [13.x] Throw ValueError in LazyCollection::combine() on mismatched lengths by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/61696
* [13.x] Fix `trans_choice()` picking the wrong plural form for negative numbers by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61700
* [13.x] Don't swallow deadlocks in `DatabaseLock` inside a transaction by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/61708
* [13.x] Fix `sortBy()` with multiple columns and `SORT_NUMERIC` truncating fractional values by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61699
* [13.x] Fix Number::format(), percentage() and currency() returning "-0" by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/61716
* [13.x] Allow assertDatabaseCount to accept an array by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61727
* [13.x] Fix multipart requests losing attached stream contents on retry by [@mehdishakki](https://github.com/mehdishakki) in https://github.com/laravel/framework/pull/61728
* [13.x] Allow enums in Queue::isPaused() by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61725
* [13.x] Fix double negation in Eloquent `whereNot()` with array conditions by [@Nejcc](https://github.com/Nejcc) in https://github.com/laravel/framework/pull/61721
* [13.x] Allow enums in environment checks by [@Taldres](https://github.com/Taldres) in https://github.com/laravel/framework/pull/61730
* [13.x] Return an empty collection from `shift($count)` on an empty collection by [@Nejcc](https://github.com/Nejcc) in https://github.com/laravel/framework/pull/61723
* [13.x] Test with real objects by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61663
* [13.x] Cloud exceptions by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61704
* [13.x] Run workflows on Windows 2025 by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/61718
* [13.x] Use constant time lookups for validator exclusions by [@owenconti](https://github.com/owenconti) in https://github.com/laravel/framework/pull/61698
* [13.x] Preserve existing PDO options when forcing emulated prepares for pooled Cloud Postgres by [@laurenschristian](https://github.com/laurenschristian) in https://github.com/laravel/framework/pull/61735
* [13.x] Fix using elsePushIf blade directive with complex conditions by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/61741
* [13.x] Fix Memcached locks longer than 30 days expiring immediately by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61742
* [13.x] Allow jobs to count worker crashes towards maxExceptions by [@williamjulianvicary](https://github.com/williamjulianvicary) in https://github.com/laravel/framework/pull/61737
* [13.x] Fix Redis throttle returning a timestamp as the remaining attempts by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61748
* Fix typos for Markdown files by [@peter279k](https://github.com/peter279k) in https://github.com/laravel/framework/pull/61746
* [13.x] Support named S3 credential providers and Cloud IAM disks by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/61676
* [13.x] Supports `phpstan/phpstan:2.2.15` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61719
* [13.x] feat: add the new 'Database\Schema\Builder::getColumn' method by [@fgaroby](https://github.com/fgaroby) in https://github.com/laravel/framework/pull/61759
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61763
* [13.x] Fix through() returning HasOneThrough for MorphMany relations by [@mrjavadseydi](https://github.com/mrjavadseydi) in https://github.com/laravel/framework/pull/61760
* [13.x] Exclude refreshed attributes when replicating models by [@ilhammmaulana](https://github.com/ilhammmaulana) in https://github.com/laravel/framework/pull/61751
* [13.x] Fix `wherePivotBetween()` being ignored by `sync()`, `detach()` and `updateExistingPivot()` by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/61747
* [13.x] Fix flaky scheduling test on Windows by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61768
* [13.x] Fix findOrFail() with an array of enum ids by [@jabysa](https://github.com/jabysa) in https://github.com/laravel/framework/pull/61765
* [13.x] Fix `Builder::with()` when a null callback is passed explicitly by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/61769
* Final Mockery cleanup by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61739
* [13.x] Treat dotted keys literally in ArrayStore::touch() by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/61777
* [13.x] Fix memoized tagged cache `many()` returning null for numeric keys by [@sajjadhossainshohag](https://github.com/sajjadhossainshohag) in https://github.com/laravel/framework/pull/61780
* [13.x] Add regression test for createPayloadUsing on the queue manager by [@fajarwz](https://github.com/fajarwz) in https://github.com/laravel/framework/pull/61773
* [13.x] Add mime type to the files reportable details by [@sbourouis](https://github.com/sbourouis) in https://github.com/laravel/framework/pull/61772
* [13.x] Explicitly enable imagick extension for CI tests by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/61756

## [v13.33.0](https://github.com/laravel/framework/compare/v13.32.0...v13.33.0) - 2026-09-22

* [13.x] Drop restart_syscalls from pcntl_signal in Worker by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61590
* Adjust when password hash is stored for authenticated sessions by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61594
* [13.x] Ability to opt out of killing the worker on job timeout by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61591
* [13.x] Fix enum keys in tagged cache many() and get() by [@Meacue](https://github.com/Meacue) in https://github.com/laravel/framework/pull/61603
* [13.x] Add opt-in support for persisting real NULL on AsCollection/AsArrayObject by [@zeinrahmad76](https://github.com/zeinrahmad76) in https://github.com/laravel/framework/pull/61596
* [13.x] Fix Eloquent Collection duplicates() with a key or callback by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/61597
* Improve Cloud job retries by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61584
* [13.x] Support brick/math 0.20 & 1.0 by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61382
* [13.x] add health-start-period to workflows by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61608
* [13.x] Resolve FormRequest attributes from parent classes by [@mdsukkur](https://github.com/mdsukkur) in https://github.com/laravel/framework/pull/61586
* [13.x] Add order() to DevCommands by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61575
* [13.x] Add EncodedParameter to RouteUrlGenerator by [@bytestream](https://github.com/bytestream) in https://github.com/laravel/framework/pull/61610
* [13.x] Add inplace() DDL algorithm modifier for index and foreign key operations by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/61602
* [13.x] Improve the value types of the Collection put method by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/61611
* Allow relative URLs for Mercure hub by [@barryvdh](https://github.com/barryvdh) in https://github.com/laravel/framework/pull/61629
* [13.x] Add server options to PostgreSQL connections by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/61627
* [13.x] Make the worker timed out exit code reachable by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/61622
* Ci mariadb 11 by [@Rhaima96](https://github.com/Rhaima96) in https://github.com/laravel/framework/pull/61615
* [13.x] Tagged memoized cache by [@joostdebruijn](https://github.com/joostdebruijn) in https://github.com/laravel/framework/pull/61593
* Add "valkey://" and "valkeys://" protocol support by [@cweiske](https://github.com/cweiske) in https://github.com/laravel/framework/pull/61635
* [13.x] Fix SQLite schema dumps containing shadow tables by [@jhm-ciberman](https://github.com/jhm-ciberman) in https://github.com/laravel/framework/pull/61637
* [13.x] Make spelling consistent across docblocks by [@shaedrich](https://github.com/shaedrich) in https://github.com/laravel/framework/pull/61631
* [13.x] Use `composer require --with-all-dependencies` to install additional requirements by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61617
* [13.x] Rebuild the phpredis client when a pipeline or transaction loses the connection by [@maduonline](https://github.com/maduonline) in https://github.com/laravel/framework/pull/61632
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61638
* [13.x] Add `--pretend` option to `install:broadcasting` command by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61633
* [13.x] Improved artisan mocking by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/61588
* [13.x] feat: refresh configured model attributes after writes by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61523
* [13.x] Pass fresh batch to `BatchFinished` and `BatchCanceled` events by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61644
* [13.x] Output empty JSON array from route:list --json when no routes match by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61642
* [13.x] Test against MariaDB 12.3 by [@Rhaima96](https://github.com/Rhaima96) in https://github.com/laravel/framework/pull/61641
* [13.x] Use default view when make:notification --markdown has no value by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61643
* [13.x] Test Improvements by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61660
* [13.x] Fix `LazyCollection::take()` with a negative limit larger than the collection by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61659
* [13.x] Skip batches that cannot be retried in queue:retry-batch by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61653
* [13.x] Consolidate overlapping tests by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61648
* [13.x] Fix order-dependent tests by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61647
* [13.x] Respect FILESYSTEM_DISK override when configuring Cloud disks by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/61664
* [13.x] Configure Laravel Cloud database read replicas by [@WendellAdriel](https://github.com/WendellAdriel) in https://github.com/laravel/framework/pull/61665
* [13.x] Remove non-string headers from NotPwndVerifier by [@kylemilloy](https://github.com/kylemilloy) in https://github.com/laravel/framework/pull/61666
* [13.x] Fix ERR invalid cursor returned when calling `$predisClient->scan(null, ...)` while using Redis 7.4 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61673
* [13.x] Restore query logging when a pretend callback throws by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61671
* [13.x] add sole to higher order proxies by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61667
* [13.x] Add `createQuietly` and `createManyQuietly` to `BelongsToMany` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61669
* [13.x] Fix `whereValueBetween()` binding expression values by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61670
* [13.x] Add opt-in native Postgres pooling for Laravel Cloud by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/61668

## [v13.32.0](https://github.com/laravel/framework/compare/v13.31.0...v13.32.0) - 2026-09-15

* [12.x] Default memoryExceededExitCode for Cloud by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61432
* Wrap the closure return type in `withFreshQueryLog()` by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/61458
* Wrap the autocompleter callback return type in `askWithCompletion()` by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/61487
* [13.x] Allow enums in queue pause/resume methods by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61464
* [13.x] Compare lowercased index names in hasIndex by [@dwjordan](https://github.com/dwjordan) in https://github.com/laravel/framework/pull/61506
* [13.x] Fix containsStrict() returning false when a closure matches a null value by [@bunyaminbilenkaratas](https://github.com/bunyaminbilenkaratas) in https://github.com/laravel/framework/pull/61507
* [13.x] Pass the exception to Eloquent violation callbacks by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61504
* [13.x] Change unused variables to named arguments by [@imanghafoori1](https://github.com/imanghafoori1) in https://github.com/laravel/framework/pull/61513
* [13.x] Update SupportBinaryCodecTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61512
* [13.x] Fix Factory::raw() with a count of zero by [@OpadaAlzaiede](https://github.com/OpadaAlzaiede) in https://github.com/laravel/framework/pull/61510
* [13.x] Add missing implementation for `SessionHandlerInterface` for PHP 9 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61517
* [13.x] Add copyToDisk & moveToDisk to FilesystemAdapter by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61511
* [13.x] Add a Mercure broadcast driver by [@dunglas](https://github.com/dunglas) in https://github.com/laravel/framework/pull/61474
* [13.x] Accept filesystem instance in `copyToDisk()` and `moveToDisk()` methods by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/61519
* [13.x] Fix Str::password() returning extra characters and throwing Va… by [@bunyaminbilenkaratas](https://github.com/bunyaminbilenkaratas) in https://github.com/laravel/framework/pull/61521
* [13.x] Fix Str::camel() not lowercasing multibyte first characters by [@rayblair06](https://github.com/rayblair06) in https://github.com/laravel/framework/pull/61545
* [13.x] Fix collapseWithKeys() crashing when the outer collection has string keys by [@rayblair06](https://github.com/rayblair06) in https://github.com/laravel/framework/pull/61539
* [13.x] Fix TypeError in SessionGuard::userFromRecaller() when getAuthPassword() is null by [@irabbi360](https://github.com/irabbi360) in https://github.com/laravel/framework/pull/61532
* Strengthen mocked tests with the real thing by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61563
* [13.x] Fix appendToPriorityList() when the referenced middleware is the first item by [@GabeSilvaDev](https://github.com/GabeSilvaDev) in https://github.com/laravel/framework/pull/61567
* [13.x] Improve collection return types for methods that mutate by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/61571
* [13.x] Add `isManagedQueue` to CloudManager by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61568
* [13.x] Fix Redis tagged cache not syncing tag entry expiration on touch by [@Ashot1995](https://github.com/Ashot1995) in https://github.com/laravel/framework/pull/61574
* [13.x] Decode job payload once by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61526
* [13.x] Fix `sum()` return type when the key matches a global function name by [@crishoj](https://github.com/crishoj) in https://github.com/laravel/framework/pull/61578
* [13.x] add UnitEnum to Authorizable contract by [@hosni](https://github.com/hosni) in https://github.com/laravel/framework/pull/61589
* [13.x] Add support for installing Mercure via broadcasting install command by [@Lea-Bar](https://github.com/Lea-Bar) in https://github.com/laravel/framework/pull/61587
* [13.x] Preserve unchanged values when encrypting readable environment files by [@mathiasgrimm](https://github.com/mathiasgrimm) in https://github.com/laravel/framework/pull/61503

## [v13.31.0](https://github.com/laravel/framework/compare/v13.30.1...v13.31.0) - 2026-09-08

* [12.x] Ensure password hash matches stored cookie before authenticating the user by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61386
* [12.x] Fix TypeError in userFromRecaller() when the recaller matches no user by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/61397
* [13.x] Add totalSize method to Queue  by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61373
* Merge branch '12.x' into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61399
* [13.x] Restore the container instance after route:cache boots a fresh application by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/61405
* [13.x] Include connection and queue on WorkerStopping when worker is killed by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61408
* [13.x] Fix lazy() and lazyById() ignoring limit() and offset() by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61402
* [13.x] `JobInterrupted` event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61412
* [13.x] Make the Redis queue driver cluster-safe (`bulk()` node-less `MULTI`; `allQueueNames()` uses `KEYS`) by [@Orrison](https://github.com/Orrison) in https://github.com/laravel/framework/pull/61198
* [13.x] feat: add chaperone support for BelongsToMany pivot models by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61152
* Dedupe common test fixtures by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61422
* [13.x] feat: improve higher order proxy generic types by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61418
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61427
* [13.x] Add `once` assertions to the mail and notification fakes by [@talaridisTh](https://github.com/talaridisTh) in https://github.com/laravel/framework/pull/61415
* Let Monolog handle deprecation exceptions by [@sysdev34-wq](https://github.com/sysdev34-wq) in https://github.com/laravel/framework/pull/61414
* [13.x] Default `memoryExceededExitCode` for Cloud by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61430
* [13.x] Fix context not being propagated to concurrent processes by [@newtonjob](https://github.com/newtonjob) in https://github.com/laravel/framework/pull/61419
* [13.x] Remove the unused Request import from the JSON:API resource stub by [@Bosun18](https://github.com/Bosun18) in https://github.com/laravel/framework/pull/61434
* [13.x] Memory leak fix in Http Client by [@skr4dan](https://github.com/skr4dan) in https://github.com/laravel/framework/pull/61438
* [13.x] Fix SelfBuilding build stack cleanup after exceptions by [@emrebalasar](https://github.com/emrebalasar) in https://github.com/laravel/framework/pull/61454
* [13.x] defer all logic to the dedicated rule by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/61445
* Wrap the closure return type in `withFreshQueryLog()` by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/61444
* [13.x] Fix `assertJsonMissingPath()` ignoring wildcards by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61441
* [13.x] Resolve the `UsePolicy` attribute from parent classes by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61439
* [13.x] Resolve the `UseEloquentBuilder` attribute from parent classes by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61440
* [13.x] Fix parameter docblocks that contradict the native signature by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/61457
* Bump softprops/action-gh-release from 3.0.2 to 3.0.3 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/61468
* [13.x] Fix RateLimited job middleware hitting limits that did not block the job by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61449
* [13.x] Add `devServerUrl()` to Vite by [@ramonmalcolm10](https://github.com/ramonmalcolm10) in https://github.com/laravel/framework/pull/61465
* [13.x] Retry phpredis commands when a connection reset surfaces as a warning by [@Orrison](https://github.com/Orrison) in https://github.com/laravel/framework/pull/61462
* [13.x] Fix callbacks deferred from within a deferred callback by [@newtonjob](https://github.com/newtonjob) in https://github.com/laravel/framework/pull/61431
* [13.x] Propagate command_retries to phpredis cluster connections by [@Orrison](https://github.com/Orrison) in https://github.com/laravel/framework/pull/61460
* [13.x] Qualify soft delete column with the query's table alias by [@arunarw](https://github.com/arunarw) in https://github.com/laravel/framework/pull/61456
* [13.x] Keep Eloquent on the direct connection during migrations by [@danielebarbaro](https://github.com/danielebarbaro) in https://github.com/laravel/framework/pull/61435
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61470
* [13.x] Fix Class `Illuminate\Session\ArraySessionHandler` implementing `SessionHandlerInterface` is missing the `create_sid()` method which will be required in PHP 9.0 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61469
* Fix route url generation under certain circumstances by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61475
* [13.x] Fix message ID and header persistence on ResendTransport by [@saurabhsharma2u](https://github.com/saurabhsharma2u) in https://github.com/laravel/framework/pull/61476
* [13.x] Fix wherePivot() closure scope being ignored in pivot table operations by [@iz-ahmad](https://github.com/iz-ahmad) in https://github.com/laravel/framework/pull/61488

## [v13.30.1](https://github.com/laravel/framework/compare/v13.30.0...v13.30.1) - 2026-09-01

* [13.x] Add connection and queue to WorkerStopping by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61387
* [13.x] Add `insertOrIgnoreReturning()` to the Eloquent builder passthru by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61393
* [13.x] Add `dropVectorIndex()` to the schema blueprint by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61391
* [13.x] Fix `limit()` being ignored on `update()` for SQL Server by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61394
* [13.x] Prevent orphaned Redis tagged cache entries by [@drewmt](https://github.com/drewmt) in https://github.com/laravel/framework/pull/61385

## [v13.30.0](https://github.com/laravel/framework/compare/v13.29.0...v13.30.0) - 2026-09-01

* [12.x] Backport #60908: Avoid quadratic wildcard rule expansion by [@matteo-palazzo](https://github.com/matteo-palazzo) in https://github.com/laravel/framework/pull/61232
* Fix resource loading by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61323
* [13.x] Output the worker stop reason in queue:work by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61339
* Fix incorrect $startTime type in Worker::stopIfNecessary docblock by [@il-m-tomita](https://github.com/il-m-tomita) in https://github.com/laravel/framework/pull/61347
* [13.x] Ability to opt out of vendor/default commands in DevCommands by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61344
* [13.x] Confine `Storage::path()` to the configured disk root by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/61343
* [13.x] Support Microsoft SQL Server DSN connection strings by [@HenkPoley](https://github.com/HenkPoley) in https://github.com/laravel/framework/pull/61341
* [13.x] Restore the facade application after route:cache boots a fresh application by [@reiarseni](https://github.com/reiarseni) in https://github.com/laravel/framework/pull/61346
* [13.x] Gracefully handle missing param value or strings with request clamps by [@kylemilloy](https://github.com/kylemilloy) in https://github.com/laravel/framework/pull/61355
* [13.x] Restore default database connection when seeding fails by [@sayful1411](https://github.com/sayful1411) in https://github.com/laravel/framework/pull/61354
* [13.x] Cloud enhancements by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61360
* [13.x] Allow retrieving command by name without resolving all commands by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61361
* [13.x] Expose methods by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61362
* [13.x] Add basic test for query explain by [@imanghafoori1](https://github.com/imanghafoori1) in https://github.com/laravel/framework/pull/61363
* [13.x] Add totalXSize methods to Cloud Queue by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61352
* [13.x] Add `chunkBy` to collections by [@JosephSilber](https://github.com/JosephSilber) in https://github.com/laravel/framework/pull/61357
* [13.x] spl_object_id over hash by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61372
* [13.x] Add createPayloadUsing directly to the queue manager by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61367
* [13.x] Set visibility on files that only exist on a read-through disk's fallback by [@sulimanbenhalim](https://github.com/sulimanbenhalim) in https://github.com/laravel/framework/pull/61375
* [12.x] Disable html by default on Laravel exception page tooltip by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61381

## [v13.29.0](https://github.com/laravel/framework/compare/v13.27.0...v13.29.0) - 2026-08-25

## [v13.27.0](https://github.com/laravel/framework/compare/v13.26.1...v13.27.0) - 2026-08-25

* [13.x] Prevent duplicate scoped instance registrations by [@jordanhavard](https://github.com/jordanhavard) in https://github.com/laravel/framework/pull/61251
* [13.x] Add `refreshForUpdate()` method to Eloquent models by [@stevebauman](https://github.com/stevebauman) in https://github.com/laravel/framework/pull/61247
* [13.x] Fix PHPUnit and Mockery deprecations in tests by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61244
* [13.x] Throw on unsuccessful responses when creating images from URLs by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/61254
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61256
* [13.x] Skip scheduled workflows on forks by [@MrPunyapal](https://github.com/MrPunyapal) in https://github.com/laravel/framework/pull/61239
* [13.x] Consolidate tearDown boilerplate into AfterEachTestSubscriber by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61245
* [13.x] Pin rector version by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61257
* [13.x] Re-introduce orWhereKey() and orWhereKeyNot() without breaking Builder subclasses by [@kevariable](https://github.com/kevariable) in https://github.com/laravel/framework/pull/61242
* [13.x] Don't force release a unique lock the job never acquired by [@sulimanbenhalim](https://github.com/sulimanbenhalim) in https://github.com/laravel/framework/pull/61234
* [13.x] Convert foreach-loop tests to data providers by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61258
* [13.x] Simplify testImageBmp by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61259
* [13.x] Add missing test coverage for Str and Stringable by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61260
* [13.x] Add Queue `totalXSize` methods by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61231
* Add MariaDB support for vector distance queries by [@Rhaima96](https://github.com/Rhaima96) in https://github.com/laravel/framework/pull/61250
* [13.x] Add `whereBinary()` to the query builder by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/61261
* [13.x] Fix `quietly()` making `throw()` unreachable on process results by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61227
* Revert "[13.x] Consolidate tearDown boilerplate into AfterEachTestSubscriber (#61245)" by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61262
* Use `nick-fields/retry` to verify clustered redis ports are available by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61263
* [13.x] Guard against `false` returns in `PhpRedisConnection::mget()` and `hmget()` by [@matthewfarrugia](https://github.com/matthewfarrugia) in https://github.com/laravel/framework/pull/61267
* [13.x] Add `stop()` and `ensureNotTimedOut()` to `FakeInvokedProcess` by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61266
* [13.x] Make eager-load constraint closures static to break Builder reference cycle by [@mspasov](https://github.com/mspasov) in https://github.com/laravel/framework/pull/61264
* [13.x] Move and copy files that only exist on a read-through disk's fallback by [@sulimanbenhalim](https://github.com/sulimanbenhalim) in https://github.com/laravel/framework/pull/61272
* [13.x] Adjust QueueTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61284
* [13.x] Introduce `InteractsWithTestCaseLifecycle::flushState()` by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/61288
* [13.x] Fix route name lost when RouteRegistrar action is not callable by [@KalimeroMK](https://github.com/KalimeroMK) in https://github.com/laravel/framework/pull/61285
* [13.x] Start a new max wait window after a debounced job runs by [@sulimanbenhalim](https://github.com/sulimanbenhalim) in https://github.com/laravel/framework/pull/61281
* [13.x] Fix nested includes not being limited when maxRelationshipDepth is zero by [@martinsoenen](https://github.com/martinsoenen) in https://github.com/laravel/framework/pull/61297
* [13.x] Give each Redis Cluster node its own data directory in CI by [@cyppe](https://github.com/cyppe) in https://github.com/laravel/framework/pull/61294
* [13.x] Ensure test namespaces are correct by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61304
* [13.x] Fix flaky memcached touch test by pinning time by [@mspasov](https://github.com/mspasov) in https://github.com/laravel/framework/pull/61301
* [13.x] Adjust database.yml timeout to 10 minutes by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61299
* [13.x] Add Postgres keepalive DSN options by [@tgivslife](https://github.com/tgivslife) in https://github.com/laravel/framework/pull/61307
* [13.x] Introduce a Cloud facade by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61275
* Normalize test fixtures by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61315
* [13.x] Treat asterisks as literal keys when merging request input by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/61309
* [13.x] Guard against non-string mac in maintenance bypass cookie by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/61314
* [13.x] Treat asterisks as literal keys when merging URI query parameters by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/61312
* [13.x] Prevent loose comparison bypass in `in_array` validation rule by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/61319
* [13.x] Prevent loose comparison bypass in contains validation rule by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/61320
* [13.x] Prevent loose comparisons in `doesnt_contain` validation rule by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/61318
* Fix resource loading by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61322
* [13.x] Treat literal dots in input keys correctly when rejecting unknown fields by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/61313
* Revert "[13.x] Prevent loose comparison bypass in contains validation rule" by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61330
* [13.x] Allow masking query bindings in exception messages by [@LauJosefsen](https://github.com/LauJosefsen) in https://github.com/laravel/framework/pull/61326
* [13.x] Share cached AWS credentials across processes for SQS queue connections by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/61321
* [13.x] Fix images created from a stream failing on the second read by [@Chy-Zaber-Bin-Zahid](https://github.com/Chy-Zaber-Bin-Zahid) in https://github.com/laravel/framework/pull/61305
* [13.x] Fix uncaught Brick MathException escaping the numeric comparison rules by [@gcotcheza](https://github.com/gcotcheza) in https://github.com/laravel/framework/pull/61332

## [v13.26.1](https://github.com/laravel/framework/compare/v13.26.0...v13.26.1) - 2026-08-18

* Revert "[13.x] feat: add orWhereKey and orWhereKeyNot to Eloquent Builder" by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61236

## [v13.26.0](https://github.com/laravel/framework/compare/v13.25.0...v13.26.0) - 2026-08-18

* [13.x] Add JobReleased event to Worker by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61108
* [13.x] Fix QueueWorkerTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61134
* [13.x] Avoid cross-slot reads when checking paused queues by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/61139
* [13.x] Add managedQueues() to the Cloud queue by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61149
* [13.x] Accept enums in `inOrderOf()` by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/61147
* [13.x] Surface paused queues in the queue worker output by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61142
* [13.x] Respect readonly=false in Microsoft SQL Server configuration by [@HenkPoley](https://github.com/HenkPoley) in https://github.com/laravel/framework/pull/61141
* [12.x] Stricten `upload` to be fetch only from request's query string for temporary upload urls by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61145
* Read-through filesystem by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61140
* [13.x] Pass a connector to PhpRedisClusterConnection so it can rebuild its client by [@tgivslife](https://github.com/tgivslife) in https://github.com/laravel/framework/pull/61161
* [13.x] Only register pail dev command when installed by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61157
* [13.x] feat: add closure support to wherePivot and orWherePivot by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61150
* [13.x] feat: add orWhereKey and orWhereKeyNot to Eloquent Builder by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61154
* [13.x] allow read through filesystems to optionally not copy by [@jimbojsb](https://github.com/jimbojsb) in https://github.com/laravel/framework/pull/61155
* [13.x] Fix constantly asking to install `multiplex` & starting `vite` on project without vite by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/61167
* [13.x] Add debounceable queued listeners by [@stevebauman](https://github.com/stevebauman) in https://github.com/laravel/framework/pull/61169
* [13.x] Add test to ensure pail is ignored if not installed by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61168
* Allow some Redis commands to retry on transient failures by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61175
* Fix Redis pipeline facade annotation by [@MNazikk](https://github.com/MNazikk) in https://github.com/laravel/framework/pull/61173
* [13.x] Remove the pinned `@laravel/multiplex` version by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/61171
* [13.x] Fix FoundationDevCommandsTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61170
* [12.x] Improves `in` validation rule from getting bypass via loose comparison by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61146
* [13.x] Retry timed-out cloud agent long-polls by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/61177
* [12.x] Retry timed-out cloud agent long-polls by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/61178
* [13.x] Scan every master node in phpredis cluster connections by [@tgivslife](https://github.com/tgivslife) in https://github.com/laravel/framework/pull/61174
* [13.x] Fix uncaptured setTestNow now() reuse in tests by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61190
* [13.x] Make process pools iterable by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61184
* [13.x] Report seeder progress in db:seed command - when a specific class is specified by [@iz-ahmad](https://github.com/iz-ahmad) in https://github.com/laravel/framework/pull/61186
* [13.x] Fix infinite scan loop when pruning stale cache tags on a Redis cluster by [@tgivslife](https://github.com/tgivslife) in https://github.com/laravel/framework/pull/61181
* [13.x] Add a dedicated exception for idle process timeouts by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61182
* [13.x] Keep the Redis connection usable when a pipeline or transaction fails by [@tgivslife](https://github.com/tgivslife) in https://github.com/laravel/framework/pull/61183
* [12.x] Escape single quotes in Postgres JSON path attributes by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61192
* [13.x] Support Guzzle 8  by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/60321
* [13.x] Add process fake assertion helpers by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61193
* [13.x] Introduce `Queue::forward()` by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61188
* [13.x] Support array commands in process fake assertions by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61197
* [13.x] Prevent TypeError when JSON:API query parameters are arrays by [@s-shiryaev](https://github.com/s-shiryaev) in https://github.com/laravel/framework/pull/61206
* More Mockery cleanup by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61199
* [13.x] fix: `expectsQuestion()` docblock to allow array answers by [@joostdebruijn](https://github.com/joostdebruijn) in https://github.com/laravel/framework/pull/61223
* [13.x] Test on MySQL 9.7 (lts) by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/61218
* [13.x] Promote nested data to top-level managed queue event by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61209
* [13.x] Rebuild the phpredis client after a cluster response error by [@tgivslife](https://github.com/tgivslife) in https://github.com/laravel/framework/pull/61214
* [13.x] Fix `throwUnless()` silently doing nothing when given a closure by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61217
* [13.x] Keep the assertion failure message when session errors are JSON serialized by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/61201
* [13.x] Add getRelatedClass to Relation by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61222
* [12.x] Promote nested data to top-level managed queue event by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61225
* Merge branch '12.x' into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61228
* [13.x] Preserve input key order when merging files in Request::all() by [@roger-hermasch](https://github.com/roger-hermasch) in https://github.com/laravel/framework/pull/61221
* Wait for Redis cluster nodes before creating the test cluster by [@crynobone](https://github.com/crynobone) with [@Copilot](https://github.com/Copilot) in https://github.com/laravel/framework/pull/61229

## [v13.25.0](https://github.com/laravel/framework/compare/v13.24.0...v13.25.0) - 2026-08-11

* [12.x] Prevent fatal errors when logging deprecations fails by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/60907
* [12.x] Fix Factory::insert() with a count of zero by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/60911
* [12.x] Fix schedule:list timezone conversion for range, step, and wildcard cron expressions by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/60913
* [12.x] Fix getMigrationBatches return type annotation by [@wouterj](https://github.com/wouterj) in https://github.com/laravel/framework/pull/60973
* [13.x] Add foreignUlidFor schema helper by [@talaridisTh](https://github.com/talaridisTh) in https://github.com/laravel/framework/pull/61036
* [13.x] Improve return type for `Arr::prependKeysWith()` by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/61034
* [13.x] Add uuid to queue fake for inspection methods by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60966
* [13.x] Respect after-commit dispatch when bulk pushing to DatabaseQueue by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/60996
* [13.x] Add a UniqueJobSkipped event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61039
* [13.x] Ensure Container::call cleans up build stack after exceptions by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/61041
* [13.x] Reject non-stream resources in HTTP fake response bodies by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/61047
* [13.x] Fix incorrect image dimensions for HEIC by [@zachiler](https://github.com/zachiler) in https://github.com/laravel/framework/pull/61010
* [13.x] Simplify most of the exceptions expectations by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61049
* [13.x] Fix Str::numbers() type annotation by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61053
* [13.x] Fix flaky Str::random distribution test by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61052
* [13.x] Normalize enum keys in typed cache getters by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/61056
* Simplify remaining exception expectations by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61058
* Apply fixes from StyleCI by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61059
* [13.x] Isolate cloud agent requests from global HTTP client configuration by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/61064
* [13.x] Fix flaky circuit breaker release delay assertions by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/61062
* [13.x] Bump minimum versions by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61033
* [13.x] Configure a socket timeout for the Cloud log driver by [@jessarcher](https://github.com/jessarcher) in https://github.com/laravel/framework/pull/61065
* [13.x] Fix:  add missing check for `#[WithoutTimestamps]` on model ignore touch by [@bram-pkg](https://github.com/bram-pkg) in https://github.com/laravel/framework/pull/61073
* [12.x] Isolate cloud agent requests from global HTTP client configuration by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/61068
* [13.x] Fix getRememberToken return type documentation by [@keibass](https://github.com/keibass) in https://github.com/laravel/framework/pull/61067
* [13.x] Respect backed enum queue names when queueing mailables by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/61066
* [13.x] Restore missing model deletion for broadcast events by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/61074
* [13.x] Use new Collection instead of Collection::make in tests by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61079
* [13.x] Add the timeout in JobTimedOut by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61060
* [12.x] Configure a socket timeout for the Cloud log driver by [@jessarcher](https://github.com/jessarcher) in https://github.com/laravel/framework/pull/61082
* [13.x] Move Testbench-based tests to tests/Integration by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61080
* Use serve defaults for dev command by [@n3crosis](https://github.com/n3crosis) in https://github.com/laravel/framework/pull/61090
* [13.x] Skip unsupported values in LazyCollection::flip() by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/61081
* [13.x] Preserve default denial response for Gate::forUser by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/61087
* [13.x] Support fail on timeout for notifications by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61072
* [13.x] Fix QueueFakeTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61091
* [13.x] Prefer consitent assertions by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61093
* [13.x] Clean up test teardown by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61078
* Prefer text input on dynamic access by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61099
* [13.x] feat: make Image::toFormat() public by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61110
* [13.x] Pass the HTTP method to retry callbacks for asynchronous HTTP requests by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/61106
* [13.x] Add `withoutCookies` method by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/61115
* [13.x] feat: implement Responsable on Image class by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61111
* [13.x] feat: add Image::fromStream method by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/61109
* [13.x] Run `artisan dev` through `@laravel/multiplex` by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/61100
* [13.x] Restore array support in Str::substrReplace by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/61105
* Revert "[13.x] Bump minimum versions" by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/61118
* [12.x] ColumnDefinition::unsigned takes a parameter, which should be documented by [@afk11](https://github.com/afk11) in https://github.com/laravel/framework/pull/61123
* [13.x] Ensure Queue drivers work for enums matching the Fake by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61116
* [13.x] Preserve queue resolution on queued mailables in MailFake by [@hamdyelbatal122](https://github.com/hamdyelbatal122) in https://github.com/laravel/framework/pull/61114
* [13.x] Handle cache maintenance mode deactivation races by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/61121
* [13.x] Fix nullable return types on the route binding registrar by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/61124
* [13.x] Mockery cleanup by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/61117
* Merge branch '12.x'  by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/61130
* [13.x] Support brick math ^0.19 by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61133
* Improve signed URL support for Vapor by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/61129
* [13.x] Add a global pause switch for queues by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/61126

## [v13.24.0](https://github.com/laravel/framework/compare/v13.23.0...v13.24.0) - 2026-08-04

* [13.x] Add `modelKeys()` to Eloquent query builder by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/60924
* [13.x] Add an array_keys validation rule by [@nebarg](https://github.com/nebarg) in https://github.com/laravel/framework/pull/60918
* [13.x] Respect job delays when bulk pushing to QueueFake by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/60916
* [13.x] Use immutable timestamps in batch testing fakes by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/60912
* [13.x] Avoid rebuilding every cached Route on CompiledRouteCollection lookups by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60909
* [13.x] Fix `DumpCommand` return type. by [@KentarouTakeda](https://github.com/KentarouTakeda) in https://github.com/laravel/framework/pull/60934
* [13.x] Re-evaluate unmatched BindWhen attributes by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/60933
* [13.x] Add if-related rector rules by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60930
* [13.x] Use self::SUCCESS/self::FAILURE in console commands by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60928
* [13.x] Fake the pwnedpasswords API in ValidationPasswordRuleTest by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60927
* fix typo by [@theHocineSaad](https://github.com/theHocineSaad) in https://github.com/laravel/framework/pull/60942
* [13.x] Memoize TestResponse::decodeResponseJson() by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60929
* [13.x] Consolidate Artisan command $name/getArguments()/getOptions() into $signature by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60926
* [13.x] Escape single quotes in Postgres JSON path attributes by [@kpanuragh](https://github.com/kpanuragh) in https://github.com/laravel/framework/pull/60923
* [13.x] Preserve relation constraints when resolving attributes during noConstraints by [@hamdyelbatal122](https://github.com/hamdyelbatal122) in https://github.com/laravel/framework/pull/60931
* [13.x] Replace throw_if/throw_unless with explicit if/throw in src/ by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60944
* [13.x] Adds dominant color detection to image driver by [@dr-codswallop](https://github.com/dr-codswallop) in https://github.com/laravel/framework/pull/60932
* Fix PendingProcess losing falsy command strings on run()/start() by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60947
* [13.x] Use Collection only()/diff() instead of filter()/reject() with in_array() by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60945
* [13.x] Use enum_value() helper in a few more places by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60983
* [13.x] Remove redundant m::close() by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60981
* [13.x] Add missing conditionable, reflection, macroable requires by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60980
* [13.x] Use Stringable::explode() instead of new Collection(explode()) by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60979
* [13.x] Prefer isEmpty()/isNotEmpty()/contains() over count() checks by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60978
* [13.x] Avoid redundant Collection passes in map/filter/reject chains by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60977
* [13.x] Detect circular alias references in Container by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60974
* [13.x] Fix pagination edge cases by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60968
* [13.x] Solve another PHP 8.5 null index deprecation by [@tontonsb](https://github.com/tontonsb) in https://github.com/laravel/framework/pull/60964
* [13.x] Prevent TypeError in Validator::validateDistinct() by [@theHocineSaad](https://github.com/theHocineSaad) in https://github.com/laravel/framework/pull/60961
* [13.x] Fix Actions remove `imagedestroy` from tests by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60957
* [13.x] Add NumberPrompt fallback by [@romain-mezghenna](https://github.com/romain-mezghenna) in https://github.com/laravel/framework/pull/60959
* [13.x] Fix PHP 8.5 null array offset deprecation in `Relation::getMorphedModel()` by [@mertasan](https://github.com/mertasan) in https://github.com/laravel/framework/pull/60954
* [13.x] Respect job delays when bulk pushing to FailoverQueue by [@Faiyajz](https://github.com/Faiyajz) in https://github.com/laravel/framework/pull/60950
* bugfix: inconsistent Guarded attribute behaviour on Pivot by [@Carnicero90](https://github.com/Carnicero90) in https://github.com/laravel/framework/pull/60952
* [13.x] Fix the ModelMakeCommand handle return type by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60989
* [13.x] Sort null-key deprecation in `LazyCollection::keyBy` by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60987
* [13.x] Fix validation stalling for minutes on large arrays by [@mariomka](https://github.com/mariomka) in https://github.com/laravel/framework/pull/60908
* [13.x] Adjust ImagickDriverTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60990
* [13.x] Add HEIC and additional AVIF support by [@riasvdv](https://github.com/riasvdv) in https://github.com/laravel/framework/pull/60922
* [13.x] Fix multibyte case-insensitive matching in Str::replace and Str::remove by [@marekmiklusek](https://github.com/marekmiklusek) in https://github.com/laravel/framework/pull/60882
* [13.x] Fix appended accessors receiving null in toArray() by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/60921
* Attempt at lock fix by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/60906
* [13.x] Sync property docblocks with their parent declarations by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60991
* [13.x] Add tests for the whereUuid and whereUlid route constraints by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/61013
* [13.x] Use strict comparisons for int-to-int checks by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61005
* [13.x] Add test for the Request matchesType method by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/61012
* Adjust URL validation logic by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61009
* [13.x] Sync FilesystemAdapter return types with the filesystem contract by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/61011
* [13.x] Use static instead of self in `LoadConfiguration` by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/61006
* [13.x] Remove unregistered skipped rector rule by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60999
* [13.x] FIX flaky dominantColor() test by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60997
* [13.x] Use PHPUnit requirement attributes instead of markTestSkipped() by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60998
* [13.x] Use reduce() instead of foreach accumulator loops by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61004
* [13.x] Remove dead parent::setUp()/tearDown() calls in tests by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60994
* [13.x] Use Str::uuid()->toString() by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60995
* [13.x] Check the class before calling relationLoaded in loadMissingRelationshipChain by [@dxiiren](https://github.com/dxiiren) in https://github.com/laravel/framework/pull/60993
* [13.x] Fix ReflectsClosures::firstClosureParameterTypes() returning wrong parameter's type by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60976
* [13.x] Avoid repeated Redis prefix/connection lookups in tag-set loops by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61002
* [13.x] early return by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/61014
* Revert "[13.x] Add if-related rector rules" by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61027
* Revert "[13.x] Use Str::uuid()->toString()" by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/61028
* [13.x] Fix `Arr::forget()` removing the wrong element by [@AlessioGiacobbe](https://github.com/AlessioGiacobbe) in https://github.com/laravel/framework/pull/61023

## [v13.23.0](https://github.com/laravel/framework/compare/v13.22.0...v13.23.0) - 2026-07-27

* Bump postcss from 8.5.15 to 8.5.23 in /src/Illuminate/Foundation/resources/exceptions/renderer by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/60884
* [13.x] Add a monthly log driver by [@SjorsO](https://github.com/SjorsO) in https://github.com/laravel/framework/pull/60892
* [13.x] Improve types in `Image` class by [@shaedrich](https://github.com/shaedrich) in https://github.com/laravel/framework/pull/60890
* Fix null handling in Arr::last() method by [@AmadulHaque](https://github.com/AmadulHaque) in https://github.com/laravel/framework/pull/60887
* [13.x] Allow ImageManager fromStorage disk to accept enums by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/60889
* [13.x] Add SES tenant support to the SES v2 transport by [@atymic](https://github.com/atymic) in https://github.com/laravel/framework/pull/60886
* Bump actions/checkout from 7.0.0 to 7.0.1 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/60900
* [13.x] Prevent fatal errors when logging deprecations fails by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/60893
* [13.x] Bump `monolog/monolog` constraint by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60894
* [13.x] Add monthly channel to logging config by [@yazansalhi](https://github.com/yazansalhi) in https://github.com/laravel/framework/pull/60895
* [13.x] Use a timing-safe comparison for the maintenance mode bypass secret by [@yazansalhi](https://github.com/yazansalhi) in https://github.com/laravel/framework/pull/60896
* [13.x] Improve `Collection::select` generic types by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/60898
* [13.x] Allow ->using(...) in ->change() migrations for PostgreSQL compatibility by [@shemgp](https://github.com/shemgp) in https://github.com/laravel/framework/pull/60901
* Revert "[13.x] Fix that retries of `ShouldBeUniqueUntilProcessing` jobs are force-releasing locks they don't own" by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/60905
* [13.x] Fix default handling in `CookieJar::queued()` by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/60904
* [13.x] Fix schedule:list timezone conversion for range, step, and wildcard cron expressions by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/60877

## [v13.22.0](https://github.com/laravel/framework/compare/v13.21.1...v13.22.0) - 2026-07-24

* [13.x] Fix PHP extensions in sqlite workflow job by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60850
* [13.x] Use new Stringable(...) instead of Str::of()/str() internally by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60852
* [13.x] Extract PHP setup steps into a shared composite action by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60851
* [13.x] add the exception to JobReleasedAfterException by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60823
* [13.x] Implement `creationTimeOfOldestPendingJob` on the QueueFake by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60730
* [13.x] Check traits in resolveClassAttribute  by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60566
* [13.x] Enable additional Rector rules by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60854
* [13.x] Optimize Str::ucfirst and Str::lcfirst using native PHP 8.4 functions by [@bunyaminbilenkaratas](https://github.com/bunyaminbilenkaratas) in https://github.com/laravel/framework/pull/60864
* [13.x] Fix queue name parameter in Mailer::later() by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/60865
* [13.x] Support stream bodies in HTTP fake responses by [@drewmt](https://github.com/drewmt) in https://github.com/laravel/framework/pull/60834
* [13.x] Allow RateLimiter to be Macroable by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60869
* [13.x] Add a `#[BindWhen()]` attribute to conditionally bind into the container by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/60862
* [13.x] Add timeout minutes to workflows by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60872
* [13.x] Restore iterable support to Arr::every() and Arr::some() by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60876
* [13.x] ColumnDefinition::unsigned takes a parameter, which should be documented by [@afk11](https://github.com/afk11) in https://github.com/laravel/framework/pull/60875
* [13.x] Add multi-queue support to queue:clear command by [@miladshakerdn](https://github.com/miladshakerdn) in https://github.com/laravel/framework/pull/60873
* [13.x] Fix Cache::touch() expiration handling by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60878
* [13.x] Mark HTTP testing credentials as sensitive by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60880
* [13.x] Allow faking DNS lookups in validation rules by [@SjorsO](https://github.com/SjorsO) in https://github.com/laravel/framework/pull/60879
* [13.x] Fix iterable support in Arr::last() by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60881
* [13.x] Support `Delay` attribute when using `Bus::batch` & bulk by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60766

## [v13.21.1](https://github.com/laravel/framework/compare/v13.20.0...v13.21.1) - 2026-07-21

## [v13.20.0](https://github.com/laravel/framework/compare/v13.19.0...v13.20.0) - 2026-07-14

* [13.x] Add missing $separator parameter to Storage facade append/prepend docblocks by [@ferhatolmez](https://github.com/ferhatolmez) in https://github.com/laravel/framework/pull/60693
* [13.x] `beforePushing` and `afterPushing` methods on `QueueFake` class by [@gdebrauwer](https://github.com/gdebrauwer) in https://github.com/laravel/framework/pull/60689
* [13.x] Add memory usage to WorkerStopping by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60613
* [13.x] Add `assertEmpty` to the Storage facade by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60658
* [13.x] Adds first-party support for `image` processing by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/59276
* [13.x] Fix operator precedence in SqsQueue size fallbacks by [@daffa-aditya-p](https://github.com/daffa-aditya-p) in https://github.com/laravel/framework/pull/60702
* Add separator params to Storage facade docblocks by [@Muhtasim-Munif-Fahim](https://github.com/Muhtasim-Munif-Fahim) in https://github.com/laravel/framework/pull/60703
* [13.x] Add test for the scheduler's quarterlyOn method by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60712
* Make MailFake::assertQueuedTimes() public by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/60710
* [13.x] Sync more getter return types with their property generics by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60699
* [13.x] Fix guessResourceName() namespace collision when class name is a substring of a parent namespace segment by [@Rubrasum](https://github.com/Rubrasum) in https://github.com/laravel/framework/pull/60707
* [13.x] Add WithoutMiddleware controller middleware attribute by [@JurianArie](https://github.com/JurianArie) in https://github.com/laravel/framework/pull/60709
* [13.x] Add incrementEachQuietly and decrementEachQuietly to Eloquent models by [@shanerbaner82](https://github.com/shanerbaner82) in https://github.com/laravel/framework/pull/60720
* [13.x] Normalize HTTP client request header lookups by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/60734
* [12.x] Enum as queue overlap key by [@finagin](https://github.com/finagin) in https://github.com/laravel/framework/pull/60722
* [13.x] Support null for shortcut field in return type array for HasParameters::getOptions (#60723) by [@wimski](https://github.com/wimski) in https://github.com/laravel/framework/pull/60728
* [13.x] Ability to set session prefix for Redis by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60700
* [13.x] Add `#[SensitiveParameter]` to parameters carrying secrets by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/60753
* [13.x] Optimize by using contains or doesntContain  by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60745
* [13.x] Remove redundant Mockery::close() calls by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60743
* [13.x] Only register pail in DevCommands when `pcntl_fork` is available by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60749
* [13.x] Use PHPUnit rector sets instead of individual rules by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60744
* [13.x] Replace manual all/any foreach loops with array_all/array_any by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60742
* [13.x] Add test for the Uri toStringable method by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60739
* [13.x] Fix Str::containsAll() returning true for an empty needles array by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60746
* [13.x] Fix stale transformations being reapplied when branching an Image after toBytes() by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60748
* [13.x] Fix Number::forHumans() and abbreviate() returning "-0" for tiny negative values by [@semx](https://github.com/semx) in https://github.com/laravel/framework/pull/60736
* [13.x] Add test for the Email rule's strict method by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60740
* [13.x] fix: providesTemporaryUploadUrls should return true for s3 driver by [@joostdebruijn](https://github.com/joostdebruijn) in https://github.com/laravel/framework/pull/60755
* [12.x] Add capitalize parameter to Stringable::initials() by [@irabbi360](https://github.com/irabbi360) in https://github.com/laravel/framework/pull/60741
* [13.x] Fix dynamic calls to incrementEachQuietly and decrementEachQuietly by [@daffa-aditya-p](https://github.com/daffa-aditya-p) in https://github.com/laravel/framework/pull/60737
* Fix BelongsToMany::touch() when related key is not `id` by [@Peeterush](https://github.com/Peeterush) in https://github.com/laravel/framework/pull/60708
* Merge branch '12.x' into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60773
* [13.x] Fix Number::forHumans() and abbreviate() scaling tiny decimals by [@daffa-aditya-p](https://github.com/daffa-aditya-p) in https://github.com/laravel/framework/pull/60768
* [13.x] Reset fake time globally after each test, drop redundant Carbon::setTestNow() cleanup by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60761
* [13.x] Ensure `make:migration` generates collision-free, ordered timestamps prefixes by [@NickSdot](https://github.com/NickSdot) in https://github.com/laravel/framework/pull/60771
* [13.x] Fix JsonApiResource relationships resolved through a closure by [@markwalet](https://github.com/markwalet) in https://github.com/laravel/framework/pull/60752
* [13.x] Fix TrustProxies at:* when multiple proxies are used by [@mattford](https://github.com/mattford) in https://github.com/laravel/framework/pull/60726

## [v13.19.0](https://github.com/laravel/framework/compare/v13.18.1...v13.19.0) - 2026-07-07

* [13.x] Support inspecting reserved jobs on the queue fake by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60644
* [13.x] Add `reduceInto` method to collection by [@JosephSilber](https://github.com/JosephSilber) in https://github.com/laravel/framework/pull/60651
* [13.x] Add `counted` method to `Str` and `Stringable` by [@JosephSilber](https://github.com/JosephSilber) in https://github.com/laravel/framework/pull/60649
* [13.x] Ensure `deletedAtColumn` is passed to `assertSoftDeleted` & `assertNotSoftDeleted` by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60657
* [13.x] Pop managed queue jobs from the cloud-agent instead of SQS by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60659
* [12.x] Pop managed queue jobs from the cloud-agent instead of SQS by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60660
* [12.x] Terminate default style value with a semicolon in ComponentAttributeBag::merge() by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60665
* Bump stefanzweifel/git-auto-commit-action from 7.1.0 to 7.2.0 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/60672
* [13.x] Update comment in `Cloud/Queue.php` by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60673
* [13.x] Add tests for relative date where clauses by [@aligulzar729](https://github.com/aligulzar729) in https://github.com/laravel/framework/pull/60675
* [13.x] Add `phpdoc_trim_consecutive_blank_line_separation rule` to pint by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60669
* [13.x] Remove deprecated `StaticCallOnNonStaticToInstanceCallRector` fixer rule by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60670
* [13.x] Allow mail config options without name by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60668
* [13.x] Adjust Queue comment after Dependabot by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60679
* [13.x] Send bulk SQS jobs via SendMessageBatch by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60645
* [13.x] Add `query` and `queryJson` HTTP testing helpers by [@shanerbaner82](https://github.com/shanerbaner82) in https://github.com/laravel/framework/pull/60662
* [13.x] Add `Http::query()` method to the HTTP client by [@shanerbaner82](https://github.com/shanerbaner82) in https://github.com/laravel/framework/pull/60663
* Merge branch '12.x' into 13.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60684
* [13.x] Add tests for the date rule's past/future/nowOrPast/nowOrFuture methods by [@aligulzar729](https://github.com/aligulzar729) in https://github.com/laravel/framework/pull/60687

## [v13.18.1](https://github.com/laravel/framework/compare/v13.18.0...v13.18.1) - 2026-07-02

* [13.x] Allow assertDatabaseEmpty to handle iterable by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60621
* [13.x] Add `input()` method to console commands by [@stevebauman](https://github.com/stevebauman) in https://github.com/laravel/framework/pull/60607
* [13.x] Handle api / json routes with Down (Maintenance) command by [@davidrushton](https://github.com/davidrushton) in https://github.com/laravel/framework/pull/60595
* [13.x] fix: respect channel name for on-demand log stacks by [@maltf0](https://github.com/maltf0) in https://github.com/laravel/framework/pull/60635
* [13.x] Support inspecting delayed jobs on the queue fake by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60636
* Add `Release` queue middleware by [@mgcodeur](https://github.com/mgcodeur) in https://github.com/laravel/framework/pull/60630
* [13.x] Update docblocks of Blueprint foreignUuid and foreignUlid to match foreignId by [@LiddleDev](https://github.com/LiddleDev) in https://github.com/laravel/framework/pull/60643
* Respect the encoding in Str::mask() when building the end of the string by [@iammcoding](https://github.com/iammcoding) in https://github.com/laravel/framework/pull/60646
* [13.x] Supports scalar Predis retry config to allows `config:cache` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60642

## [v13.18.0](https://github.com/laravel/framework/compare/v13.17.0...v13.18.0) - 2026-06-30

* [13.x] Further reduce cache hits when using debounced jobs by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60575
* Add priority-based registration to dev commands by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/60580
* fix: cache headers not set on HEAD requests by [@c0defre4k](https://github.com/c0defre4k) in https://github.com/laravel/framework/pull/60589
* [13.x] Add conditional return types to several methods by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/60586
* [13.x] Sync getter return types with their property generics by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60591
* [13.x] Expose jobs processed count and last job timestamp on the WorkerStopping event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60592
* [13.x] Prevent restored event when soft delete restore fails by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/60605
* [13.x] Ensure lastJobProcessedAt is null if nothing is processed by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60608
* Fix RateLimited middleware not serializing releaseAfter in __sleep() by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60609
* Use `--kill-others-on-fail` for `artisan dev` by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/60606
* [13.x] Fix Number::forHumans() and Number::abbreviate() crashing on INF/NAN by [@humamj1](https://github.com/humamj1) in https://github.com/laravel/framework/pull/60617
* [13.x] Fix Json parsing for top level zero bodies by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/60614
* [13.x] schedule:work catch signals by [@rforced](https://github.com/rforced) in https://github.com/laravel/framework/pull/60616
* Bump the github-actions group with 2 updates by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/60622
* [13.x] Fix Number::fileSize crashing on INF/NAN inputs by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60625
* [13.x] Fix flexible() lock and defer label collisions in TaggedCache by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60626

## [v13.17.0](https://github.com/laravel/framework/compare/v13.16.1...v13.17.0) - 2026-06-23

* [12.x] Add multi-type union support to Illuminate JsonSchema by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/60462
* [12.x] Add new error messages for detecting lost connections by [@mfn](https://github.com/mfn) in https://github.com/laravel/framework/pull/60472
* [12.x] Ability to refresh cache locks by [@bytestream](https://github.com/bytestream) in https://github.com/laravel/framework/pull/58349
* [12.x] Guard JsonSchema deserializer against unbounded $ref expansion by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/60524
* [13.x] Improve types of InteractsWithData when* helpers by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60536
* [13.x] Add missing [@throws](https://github.com/throws) \ReflectionException annotations by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60535
* [13.x] Add nightly workflow to verify framework install by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60532
* [13.x] Fix DevCommands vendor registration check skipping userland frames by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/60538
* [13.x] Fix FileStore cache deserialization with short timestamps by [@hamdyelbatal122](https://github.com/hamdyelbatal122) in https://github.com/laravel/framework/pull/60543
* [13.x] Add missing [@throws](https://github.com/throws) \InvalidArgumentException annotations by [@maiobarbero](https://github.com/maiobarbero) in https://github.com/laravel/framework/pull/60546
* [12.x] Fix Postgres whereDate/whereTime crash when column is Expression by [@irabbi360](https://github.com/irabbi360) in https://github.com/laravel/framework/pull/60540
* [13.x] Add route metadata support by [@benbjurstrom](https://github.com/benbjurstrom) in https://github.com/laravel/framework/pull/60530
* [13.x] Make between()/unlessBetween() independent of timezone() call order by [@ManicardiFrancesco](https://github.com/ManicardiFrancesco) in https://github.com/laravel/framework/pull/60518
* [13.X] Fix too narrow typehint for validateBoolean and validateNumeric by [@chippisc](https://github.com/chippisc) in https://github.com/laravel/framework/pull/60549
* [13.x] Fix: typo by [@alipowerful7](https://github.com/alipowerful7) in https://github.com/laravel/framework/pull/60556
* [13.x] Fix too narrow array-shape typehints where the first parameter is optional by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60553
* [13.x] Add Postgres transaction pooler support by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/60425
* [13.x] Should Not Retry Exception Handler by [@alexbowers](https://github.com/alexbowers) in https://github.com/laravel/framework/pull/60552
* Bump actions/checkout from 6.0.3 to 7.0.0 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/60562
* [13.x] Allow brick/math 0.18 by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60560
* [13.x] Reduce cache hits when debouncing with maxWait by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60559
* Merge branch `12.x` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60568
* Clear transaction manager state on disconnect by [@lazerg](https://github.com/lazerg) in https://github.com/laravel/framework/pull/60574
* [13.x] Add `without-migration-data` flag to DumpCommand by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60570
* Add `dev:list` command and track dev command source by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/60573

## [v13.16.1](https://github.com/laravel/framework/compare/v13.16.0...v13.16.1) - 2026-06-16

* [13.x] Ensure DevCommands doesnt stop itself from registering by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60526

## [v13.16.0](https://github.com/laravel/framework/compare/v13.15.0...v13.16.0) - 2026-06-16

* [13.x] Fix incorrect casing of StdClass in SupportHelpersTest by [@Soean](https://github.com/Soean) in https://github.com/laravel/framework/pull/60479
* [13.x] Fix shell quoting when scheduled commands run as another user by [@igorlealantunes](https://github.com/igorlealantunes) in https://github.com/laravel/framework/pull/60469
* [13.x] Improve return type for `Localizable::withLocale()` by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/60466
* [13.x] Allow RouteParameter to use the attributed parameter name by [@SanderSander](https://github.com/SanderSander) in https://github.com/laravel/framework/pull/60465
* [13.x] Adjust CHANGELOG.md by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60464
* [13.x] Add generic to HasEvents::dispatchesEvents() return type by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60463
* [13.x] Improve return types for model callback-scope helpers by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60481
* [13.x] Support enum for broadcastAs by [@alexbowers](https://github.com/alexbowers) in https://github.com/laravel/framework/pull/60483
* [13.x] Improve return types for database connection callback wrappers by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60484
* [13.x] Add `array` maintenance mode driver for parallel testing by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/60489
* [13.x] Add `whenFilledEnum` method to `InteractsWithData` by [@astandkaya](https://github.com/astandkaya) in https://github.com/laravel/framework/pull/60486
* [13.x] Add array to supported maintainance mode drivers doc by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60490
* Bump esbuild, [@tailwindcss](https://github.com/tailwindcss)/vite and vite in /src/Illuminate/Foundation/resources/exceptions/renderer by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/60501
* Improve return types for the remaining callback-passthrough helpers by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60500
* Bump shivammathur/setup-php from 2.37.1 to 2.37.2 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/60512
* [13.x] Add missing [@throws](https://github.com/throws) \JsonException annotations by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60514
* [13.x] Improve return types for callback-passthrough interfaces and helpers by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60513
* Improve types of `InteractsWithData::whenEnum` by [@takaram](https://github.com/takaram) in https://github.com/laravel/framework/pull/60507
* [13.x] Ensure hashtags are removed via release script by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60505
* Add anyOf support to JSON schema by [@dbpolito](https://github.com/dbpolito) in https://github.com/laravel/framework/pull/60509
* [13.x] Fix `Batchable::batching` for finished batches by [@miladev95](https://github.com/miladev95) in https://github.com/laravel/framework/pull/60511
* [13.x] Add `withCookies` method to `ResponseTrait` by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60503
* Add `artisan dev` command by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/60412
* [13.x] Add correct return type to FileHelpers extension method by [@MatthieuFlaceliere](https://github.com/MatthieuFlaceliere) in https://github.com/laravel/framework/pull/60515
* Guard JsonSchema deserializer against unbounded $ref expansion by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/60517
* [13.x] Support Queue attributes on traits by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60519
* [13.x] Harden HTTP client request and fake response serialization by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/60522

## [v13.15.0](https://github.com/laravel/framework/compare/v13.14.0...v13.15.0) - 2026-06-09

* [12.x] Fix infinite recursion when defining model scope with attribute as private by [@noefleury](https://github.com/noefleury) in https://github.com/laravel/framework/pull/59958
  
* [12.x] Fix infinite recursion when middleware group referencing itself by [@noefleury](https://github.com/noefleury) in https://github.com/laravel/framework/pull/60002
  
* [12.x] Backport #60000 to 12.x by [@iWader](https://github.com/iWader) in https://github.com/laravel/framework/pull/60006
  
* [12.x] Narrow attachment url scheme by [@benbjurstrom](https://github.com/benbjurstrom) in https://github.com/laravel/framework/pull/60035
  
* [12.x] backport #60045 to 12.x by [@levikl](https://github.com/levikl) in https://github.com/laravel/framework/pull/60052
  
* [12.x] Back port cloud queues by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/60122
  
* [12.x] Fix Number::fileSize() handling of negative byte values by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60147
  
* [12.x] Remove stale PHPStan ignore comments from type tests by [@jradtilbrook](https://github.com/jradtilbrook) in https://github.com/laravel/framework/pull/60167
  
* [12.x] Output cloud request ID in logs by [@jradtilbrook](https://github.com/jradtilbrook) in https://github.com/laravel/framework/pull/60166
  
* [12.x] Dedicated Cloud Queue by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60181
  
* [12.x] Rename X-Request-ID header to Cloud-Request-ID by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60189
  
* [12.x] Boot managed queues before service providers boot by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60199
  
* [12.x] Accept Symfony's new control-characters exception message in mailer test by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60203
  
* [12.x] Fix queue:failed command to show real class name by [@clementmas](https://github.com/clementmas) in https://github.com/laravel/framework/pull/60279
  
* [12.x] Throw ManagedQueueNotFoundException when a managed queue is missing by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60276
  
* [12.x] Preserve empty HTTP attach contents by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/60291
  
* Fix [@params](https://github.com/params) typo in Fluent and MessageBag toPrettyJson() docblocks by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60313
  
* [12.x] Fix regex typo in Env::addVariableToEnvContents that prevented quotin… by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60312
  
* [12.x] Fix Number::trim() returning null for INF and NAN values by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60322
  
* [12.x] Fix FIFO queue name normalization in Cloud managed queues by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60316
  
* [12.x] Fix Number::pairs() infinite loop when $by is zero or negative by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60324
  
* [12.x] Ensure path seperators aren't encoded in LocalFilesystemAdapter by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60350
  
* [12.x] Ensure `config` is bound before trying to log deprecation notice by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60376
  
* [12.x] Add JSON Schema array deserializer by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/60387
  
* [13.x] Fix validation bypass in date_equals rule due to loose comparison by [@gr8man](https://github.com/gr8man) in https://github.com/laravel/framework/pull/60393
  
* [13.x] Add Macroable to InvokedProcess by [@yoeriboven](https://github.com/yoeriboven) in https://github.com/laravel/framework/pull/60392
  
* [13.x] Restrict allowed classes in routing unserialization by [@gr8man](https://github.com/gr8man) in https://github.com/laravel/framework/pull/60391
  
* [13.x] Extract flexible cache created-key prefix into a named constant by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60390
  
* [13.x] Add missing type hints to WorkerIdle and listenForSignals to match sibling events by [@Amirhf1](https://github.com/Amirhf1) in https://github.com/laravel/framework/pull/60389
  
* [13.x] Allow enums in Queue::route by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60402
  
* [13.x] Ensure unchanged compiled Blade views are not left expired by [@dansan92](https://github.com/dansan92) in https://github.com/laravel/framework/pull/60401
  
* [12.x] Skip pg_collation lookup in compileColumns() on PostgreSQL servers before 9.1 by [@fissible](https://github.com/fissible) in https://github.com/laravel/framework/pull/60400
  
* [13.x] Add units to queue attributes by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60431
  
* [13.x] Add Prohibitable to `cache:clear` and `queue:flush` by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60430
  
* [13.x] Refactor: use `Repository::FLEXIBLE_CREATED_KEY_PREFIX` in test by [@alipowerful7](https://github.com/alipowerful7) in https://github.com/laravel/framework/pull/60424
  
* [13.x] Refactor: add `\JsonException` by [@alipowerful7](https://github.com/alipowerful7) in https://github.com/laravel/framework/pull/60423
  
* [13.x] Add generics to DatabaseTransactionsManager transaction getters by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60420
  
* [13.x] Fix: add `@throws \ReflectionException` by [@alipowerful7](https://github.com/alipowerful7) in https://github.com/laravel/framework/pull/60436
  
* [13.x] Fix: add `|null` in doc blocks by [@alipowerful7](https://github.com/alipowerful7) in https://github.com/laravel/framework/pull/60435
  
* Merge branch 12.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60441
  
* [13.x] fix model:prune Command options validation typo by [@clemblanco](https://github.com/clemblanco) in https://github.com/laravel/framework/pull/60444
  
* [13.x] Add typed translation accessors by [@dansan92](https://github.com/dansan92) in https://github.com/laravel/framework/pull/60443
  
* [13.x] Fix HandleExceptions fatal when static::$app is null during Octane request marshaling by [@majidfeiz](https://github.com/majidfeiz) in https://github.com/laravel/framework/pull/60439
  
* [13.x] Adjust PruneCommandTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60445
  
* [13.x] Add generic to QueueRoutes::all() return type by [@dfinchenko](https://github.com/dfinchenko) in https://github.com/laravel/framework/pull/60447
  
* [13.x] Pass reflection parameter to contextual attribute resolve method by [@SanderSander](https://github.com/SanderSander) in https://github.com/laravel/framework/pull/60457
  
* Add multi-type union support to Illuminate JsonSchema by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/60455
  
* [13.x] Cache `rememberWithState()` by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60385
  

## [v13.14.0](https://github.com/laravel/framework/compare/v13.13.0...v13.14.0) - 2026-06-04

* [13.x] Register the lazy refresh hook on all connections by [@tontonsb](https://github.com/tontonsb) in https://github.com/laravel/framework/pull/60359
* [13.x] Cache falsy JSON payloads in HTTP client responses by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/60357
* GitHub Actions hardening by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/60363
* Bump the github-actions group with 4 updates by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/60364
* [13.x] Fix `Request::createFromBase()` compatibility with Symfony 8.1 by [@irabbi360](https://github.com/irabbi360) in https://github.com/laravel/framework/pull/60354
* [13.x] Set default cooldown for GitHub Actions updates by [@JurianArie](https://github.com/JurianArie) in https://github.com/laravel/framework/pull/60368
* [13.x] Fix `Message::embed` data attachment handling by [@miladev95](https://github.com/miladev95) in https://github.com/laravel/framework/pull/60361
* [13.x] Namespace the cloud logging formatter by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/60362
* Grant contents: read to pull requests workflow by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/60370
* [13.x] Respect child queue properties over inherited attributes by [@mattiasgeniar](https://github.com/mattiasgeniar) in https://github.com/laravel/framework/pull/60369
* Grant contents: read and pull-requests: write to issues workflow by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/60371
* Use least-privilege permissions for pull requests and issues workflows by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/60372
* Pin pull requests and issues workflows to latest laravel/.github by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/60373
* Enable Dependabot auto-merge by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/60383
* [13.x] Foundation\Cloud\Events: remove an unused import and fix docblock by [@oliverquynh](https://github.com/oliverquynh) in https://github.com/laravel/framework/pull/60378
* [13.x] Fix StartSession docblock by [@oliverquynh](https://github.com/oliverquynh) in https://github.com/laravel/framework/pull/60375
* [13.x] Add JSON Schema array deserializer by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/framework/pull/60384
* [13.x] Add queue to InspectedJob by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60374
* [13.x] Fix treatment of null headers by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/60386
* [13.x] Add units to DebounceFor by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60388

## [v13.13.0](https://github.com/laravel/framework/compare/v13.12.0...v13.13.0) - 2026-06-02

* [13.x] Add stan ignore for MySqlSchemaState by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60284
* [13.x] Add attachFromStorage helpers to notification MailMessage by [@LucasCavalheri](https://github.com/LucasCavalheri) in https://github.com/laravel/framework/pull/60268
* [13.x] Allow Http Client to be used as PSR Client by [@willrowe](https://github.com/willrowe) in https://github.com/laravel/framework/pull/60295
* [13.x] Normalize HTTP client header values by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/60292
* [13.x] Report MultipleRecordsFoundException from sole() by [@PeteBishwhip](https://github.com/PeteBishwhip) in https://github.com/laravel/framework/pull/60294
* [13.x] Hint unit in `UniqueFor` by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60289
* [13.x] Fix inverted ratio comparison operators in image dimension validation by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/60290
* [13.x] Allow scheduler to opt out of pause and interrupt cache checks by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60226
* [13.x] Enhance Cache attribute to support memoization by [@jenky](https://github.com/jenky) in https://github.com/laravel/framework/pull/60309
* [13.x] Indicate an event was skipped by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60311
* [13.x] Fix `Illuminate\Http\Response` compatibility against Symfony 8.1 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60318
* fix: fix isUniqueConstraintError to catch SQL Server error 2627 by [@ErfanMomeniii](https://github.com/ErfanMomeniii) in https://github.com/laravel/framework/pull/60320
* [13.x] Fix FIFO queue name normalization in Cloud managed queues by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60315
* fix: `whereDate` and `whereTime` crash when $column is an `Expression` by [@ahawlitschek](https://github.com/ahawlitschek) in https://github.com/laravel/framework/pull/60314
* [13.x] Introduce Bus::bulk() by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60297
* [13.x] Fix time-sensitive flaky test in NotificationDatabaseChannelTest by [@KentarouTakeda](https://github.com/KentarouTakeda) in https://github.com/laravel/framework/pull/60333
* fix: Add content_id to inline attachment handling in CloudflareTransport by [@pablo-gonzalez-helpwan](https://github.com/pablo-gonzalez-helpwan) in https://github.com/laravel/framework/pull/60330
* [13.x] Add payload to InspectedJob by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60326
* Added MariaDB vector index capability by [@michielvaneerd](https://github.com/michielvaneerd) in https://github.com/laravel/framework/pull/60334
* Fix [@theme](https://github.com/theme) directive collision in health check view by [@cathrinevaage](https://github.com/cathrinevaage) in https://github.com/laravel/framework/pull/60340
* [13.x] Remove unused variables from tests by [@oliverquynh](https://github.com/oliverquynh) in https://github.com/laravel/framework/pull/60338
* [13.x] fix: Queue and Connection attributes in Mailable::queue() and later() by [@irabbi360](https://github.com/irabbi360) in https://github.com/laravel/framework/pull/60328
* [13.x] Fix ValidationImageFileRuleTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60348
* [13.x] `schedule:pause` command should error when its disabled by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60347

## [v13.12.0](https://github.com/laravel/framework/compare/v13.11.2...v13.12.0) - 2026-05-26

* [13.x] Accept Symfony's new control-characters exception message in mailer test by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60202
* [13.x] Ability to opt out of worker restart on lost connection by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60201
* [13.x] Resolve scheduled event callback parameter by type rather than name by [@kayw-geek](https://github.com/kayw-geek) in https://github.com/laravel/framework/pull/60197
* [13.x] default clear() queue driver param to null by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60192
* [13.x] Fix path separator being encoded for LocalFilesystemAdapter by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60194
* [13.x] feat: add factory to pivot stub by [@ludo237](https://github.com/ludo237) in https://github.com/laravel/framework/pull/60204
* [13.x] Fix incorrect type hint in Optional::offsetUnset() docblock by [@rpsohag](https://github.com/rpsohag) in https://github.com/laravel/framework/pull/60207
* [13.x] Make ClearCommand prohibitable by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60215
* [13.x] Allow auto discovered listeners to opt out of discovery by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60209
* [13.x] Ensure Up/Down commands report exceptions by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60232
* [13.x] Fix path separator encoding in temporaryUrl on local disk by [@kayw-geek](https://github.com/kayw-geek) in https://github.com/laravel/framework/pull/60230
* [13.x] Add assertJsonPathsCanonicalizing to TestResponse by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/60225
* [13.x] Add `normalize` parameter to `Str::studly()` and `Str::pascal()` by [@hotmeteor](https://github.com/hotmeteor) in https://github.com/laravel/framework/pull/60229
* [13.x] Fix async HTTP retries when using array backoff values by [@LucasCavalheri](https://github.com/LucasCavalheri) in https://github.com/laravel/framework/pull/60214
* [13.x] Replace compact with explicit arrays by [@parkourben99](https://github.com/parkourben99) in https://github.com/laravel/framework/pull/60234
* [13.x] Add prohibited to KeyGenerateCommand by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60224
* [13.x] remove last `compact()` call by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/60235
* [13.x] Allow JsonSchema fluent boolean flags to be unset by [@LucasCavalheri](https://github.com/LucasCavalheri) in https://github.com/laravel/framework/pull/60239
* [13.x] battle harden when scheme is present in the config by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/60237
* [13.x] Rector : Always convert `compact()` to variables by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60236
* [13.x] Add attributes to Scheduler by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60255
* [13.x] Guard base_path() call in SQLiteConnector for standalone usage by [@YoussefMansour9](https://github.com/YoussefMansour9) in https://github.com/laravel/framework/pull/60266
* [13.x] Fix incorrect [@return](https://github.com/return) types in Number::spell(), ordinal(), and spellOrdinal() by [@AmdadulShakib](https://github.com/AmdadulShakib) in https://github.com/laravel/framework/pull/60263
* [13.x] Supports using URI-based connection for SQLite using `file:` prefix by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60261
* [13.x] Add `Client\Request::uri()` by [@stevebauman](https://github.com/stevebauman) in https://github.com/laravel/framework/pull/60282
* [13.x] View\Factory::flushComponents() doesn't reset $slots / $slotStack by [@martinsoenen](https://github.com/martinsoenen) in https://github.com/laravel/framework/pull/60283
* [13.x] Throw ManagedQueueNotFoundException when a managed queue is missing by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60275

## [v13.11.2](https://github.com/laravel/framework/compare/v13.11.1...v13.11.2) - 2026-05-20

* [13.x] Fix lifecycle deferred event methods by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60190
* [13.x] Boot managed queues before service providers boot by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60198

## [v13.11.1](https://github.com/laravel/framework/compare/v13.11.0...v13.11.1) - 2026-05-19

* Normalize Windows env variable comparison in ServeCommand by [@wangchenxudev](https://github.com/wangchenxudev) in https://github.com/laravel/framework/pull/60183
* [13.x] Rename X-Request-ID header to Cloud-Request-ID by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60188

## [v13.11.0](https://github.com/laravel/framework/compare/v13.10.0...v13.11.0) - 2026-05-19

* [13.x] Dedicated Cloud Queue by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/60180

## [v13.10.0](https://github.com/laravel/framework/compare/v13.9.0...v13.10.0) - 2026-05-19

* [13.x] Improve queue metric tests by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/60124
* [13.x] Add tests for SeeInHtml constraint covering unicode whitespace by [@scabarcas17](https://github.com/scabarcas17) in https://github.com/laravel/framework/pull/60128
* [13.x] Fix starts_with/ends_with rules rejecting numeric values by [@aydinfatih](https://github.com/aydinfatih) in https://github.com/laravel/framework/pull/60120
* Fix typo in docblock for listManagementOptions method in SesV2Transport by [@daliendev](https://github.com/daliendev) in https://github.com/laravel/framework/pull/60115
* [13.x] Fix typo in mergeAttributeFromCachedCasts() PHPDoc comment by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/60112
* [13.x] Optimize Worker queue pause check by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60109
* [13.x] Fix typo in preg_replace_array() PHPDoc comment by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/60111
* Add storage store by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/60131
* Fix typo in Builder::getRelation() comment by [@rpsohag](https://github.com/rpsohag) in https://github.com/laravel/framework/pull/60130
* URL Encode Paths by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/60137
* [13.x] Add WorkerIdle event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60134
* [13.x] Replace [@return](https://github.com/return) with [@var](https://github.com/var) on docblocks for properties in tests by [@scabarcas17](https://github.com/scabarcas17) in https://github.com/laravel/framework/pull/60132
* [13.x] Pass WorkerOptions to Pausing/Resuming/Interrupted by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60135
* [13.x] Switch force check in Worker by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60145
* [13.x] Skip delimiter filesystem tests on Windows  by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60143
* Delimit aggregate alias by [@willrowe](https://github.com/willrowe) in https://github.com/laravel/framework/pull/60140
* [13.x] Allow lifecycle and output callbacks on Schedule::group() by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60133
* [13.x] Allow passing scheduled `Event` in callbacks by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60144
* Validate against line breaks in emails by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/60151
* [13.x] Add `assertPushedOnce()` by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/60150
* [13.x] Fix callable usage in `Event@callEventCallback()` by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60148
* [13.x] Fix numeric property names being cast to integers in JsonSchema requi… by [@irabbi360](https://github.com/irabbi360) in https://github.com/laravel/framework/pull/60149
* [13.x] Pass worker options to Looping by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60153
* [13.x] Support enum queue names in QueueFake by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/60161
* [13.x] Remove obsolete [@phpstan-ignore](https://github.com/phpstan-ignore) clauses by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/60164
* [13.x] Consistent test OS attributes by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/60162
* Output cloud request ID in logs by [@jradtilbrook](https://github.com/jradtilbrook) in https://github.com/laravel/framework/pull/60156
* [13.x] Optionally flush the SQS overflow store on queue:clear by [@Orrison](https://github.com/Orrison) in https://github.com/laravel/framework/pull/60138
* [13.x] Add JSON output option to ListFailedCommand and corresponding tests by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/60168
* [13.x] Add schema foreign key existence helper by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/60169
* Stop when empty for by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/60176
* [13.x] Add initial value type to return of `reduce` and `reduceWithKeys` by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/60178
* [13.x] Fix incorrect type hint in EncodedHtmlString::convert() docblock by [@rpsohag](https://github.com/rpsohag) in https://github.com/laravel/framework/pull/60186

## [v13.9.0](https://github.com/laravel/framework/compare/v13.8.0...v13.9.0) - 2026-05-13

* [13.x] Fix issue using custom aws credential providers by [@iWader](https://github.com/iWader) in https://github.com/laravel/framework/pull/60000
* [13.x] Revert "Correct Factory::configure [@return](https://github.com/return) to $this (#59963)" by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/60004
* [13.x] Replace `mb_split` with `preg_split` by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/60012
* [13.x] Keep calls to implode() consistent by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60013
* [13.x] update `rand()` to `mt_rand()` by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/60018
* [13.x] remove `mt_srand()` deprecated "mode" argument by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/60020
* [13.x] Remove useless `fail-fast` option by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60019
* [13.x] Prefer spaceship operator when possible by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60015
* [13.x] Fix incorrectly opened DocBlocks by [@CasEbb](https://github.com/CasEbb) in https://github.com/laravel/framework/pull/60014
* [13.x] Ensure that the named arguments are sorted during a call by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/60017
* [13.x] Rely on guzzlehttp/psr7 for nested multipart array expansion - Fix #59992 by [@RomainMazB](https://github.com/RomainMazB) in https://github.com/laravel/framework/pull/59984
* [13.x] Add PreparesForDispatch interface for Jobs by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59879
* Add support to scoped filesystem for Cloud by [@jeremynikolic](https://github.com/jeremynikolic) in https://github.com/laravel/framework/pull/60030
* [13.x] Unused `$parameters` in `validate*case()` by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/60024
* [13.x] Narrow attachment url scheme by [@benbjurstrom](https://github.com/benbjurstrom) in https://github.com/laravel/framework/pull/60034
* [13.x] Skip allocation in mergeFillable/Appends/Hidden/Visible when input is empty by [@olivier-zenchef](https://github.com/olivier-zenchef) in https://github.com/laravel/framework/pull/60008
* add generic return types to `Builder` paginate methods by [@levikl](https://github.com/levikl) in https://github.com/laravel/framework/pull/60045
* [13.x] Make PendingDispatch conditionable by [@kevinb1989](https://github.com/kevinb1989) in https://github.com/laravel/framework/pull/60047
* [13.x] Display error in `queue:pause` when `Worker` isn't pausable by [@weshooper](https://github.com/weshooper) in https://github.com/laravel/framework/pull/60023
* [13.x] Add tests for `Attachment::fromUrl()` URL scheme validation by [@mdalikadar](https://github.com/mdalikadar) in https://github.com/laravel/framework/pull/60054
* [13.x] Fix [@params](https://github.com/params) typo in toPrettyJson docblocks by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/60050
* [13.x] re-add docblock for `apply()` method by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/60055
* [13.x] Add unicode modifier to preg_split by [@rodrigopedra](https://github.com/rodrigopedra) in https://github.com/laravel/framework/pull/60056
* [13.x] Add name to MigrationStarted/MigrationEnded events by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60059
* [13.x] Ability to override the Worker timeout exit code by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/60072
* [13.x] Add method to convert a Password instance to a passwordrules string by [@imliam](https://github.com/imliam) in https://github.com/laravel/framework/pull/60070
* add index for database performance by [@DGarbs51](https://github.com/DGarbs51) in https://github.com/laravel/framework/pull/60073
* [13.x] Add optional disk storage for large SQS queue payloads by [@Orrison](https://github.com/Orrison) in https://github.com/laravel/framework/pull/59734
* [13.x] Cloud queue metrics by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/60074
* [13.x] reset Lottery on test case teardown by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60083
* [13.x] Add support for `after_commit` for Cloud queue metrics by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/60078
* [13.x] Remove Composer `github-oauth` credentials on Linux & Windows Actions by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60095
* Revert "[13.x] Remove Composer `github-oauth` credentials on Linux & Windows Actions" by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/60100
* [13.x] Support config caching with Cloud queues by [@timacdonald](https://github.com/timacdonald) in https://github.com/laravel/framework/pull/60094
* [13.x] Support Concurrency Run Timeouts by [@dbpolito](https://github.com/dbpolito) in https://github.com/laravel/framework/pull/60105
* [13.x] Allow passing a Closure to `ThrottlesExceptions` middleware by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/60103
* [13.x] Add enum support to contextual attribute binding by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/60092
* [13.x] Add foreignUuidFor schema helper by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/60091
* [13.x] Add unicode modifier to SeeInHtml normalize whitespace regex by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/60090
* [13.x] Replace [@return](https://github.com/return) with [@var](https://github.com/var) on property docblocks by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/60087
* Fix grammatical error in Lottery::alwaysLose() PHPDoc comment by [@rpsohag](https://github.com/rpsohag) in https://github.com/laravel/framework/pull/60086
* Fix typo in Sleep::microsecond() PHPDoc comment by [@rpsohag](https://github.com/rpsohag) in https://github.com/laravel/framework/pull/60085

## [v13.8.0](https://github.com/laravel/framework/compare/v13.7.0...v13.8.0) - 2026-05-05

* [12.x] `schedule:list` display expression in the correct timezone by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/59307
* [12.x] Fix validation wildcard array message type error by [@sadique-cws](https://github.com/sadique-cws) in https://github.com/laravel/framework/pull/59339
* Preserve class type of mocked classes by [@AJenbo](https://github.com/AJenbo) in https://github.com/laravel/framework/pull/59353
* Preserve types on partialMock() and spy() by [@AJenbo](https://github.com/AJenbo) in https://github.com/laravel/framework/pull/59384
* Fix missing UnitEnum support in ModelNotFoundException by [@jtheuerkauf](https://github.com/jtheuerkauf) in https://github.com/laravel/framework/pull/59423
* [12.x] Fix macros with static closures by [@FeBe95](https://github.com/FeBe95) in https://github.com/laravel/framework/pull/59449
* Correct Storage::fake() return type by [@AJenbo](https://github.com/AJenbo) in https://github.com/laravel/framework/pull/59469
* [12.x] Fix callable type for freezeTime, freezeSecond, and travelTo by [@nbayramberdiyev](https://github.com/nbayramberdiyev) in https://github.com/laravel/framework/pull/59466
* [12.x] Support string abstract in mock/partialMock/spy PHPDoc by [@kayw-geek](https://github.com/kayw-geek) in https://github.com/laravel/framework/pull/59477
* Document thrown exceptions in FilesystemAdapter by [@AJenbo](https://github.com/AJenbo) in https://github.com/laravel/framework/pull/59534
* Hint \Redis `@mixin` on Connection by [@AJenbo](https://github.com/AJenbo) in https://github.com/laravel/framework/pull/59532
* [12.x] Use PDO subclass polyfill by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59640
* [12.x] Fix infinite rate limiter TTL on custom increments by [@paulandroshchuk](https://github.com/paulandroshchuk) in https://github.com/laravel/framework/pull/59693
* [12.x] Support named credential providers for SQS queue connections by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/59754
* [12.x] Prevent array to string conversion in signature validation by [@alies-dev](https://github.com/alies-dev) in https://github.com/laravel/framework/pull/59778
* [12.x] Memoize credentials in SqsConnector by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/59867
* [12.x] Disable pausing on managed queue workers by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/59871
* [DRAFT] Verify merging `12.x` branch by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/59929
* [13.x] Exclude expired locks in DatabaseLock::isLock by [@JurianArie](https://github.com/JurianArie) in https://github.com/laravel/framework/pull/59948
* [13.x] Merge attribute-provided middleware with existing middleware by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59944
* [13.x] Tighten getCurrentSchemaListing [@return](https://github.com/return) in MySQL and SQLite builders by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59942
* [13.x] Correct Repository::setStore [@return](https://github.com/return) to $this by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59940
* [13.x] Correct Limit::none() [@return](https://github.com/return) type to Unlimited by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59938
* [13.x] Add collation to processColumns and getColumns return shape by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59937
* [13.x] Mark processViews schema field nullable in [@return](https://github.com/return) shape by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59941
* Improve docblock wording in AurthorizationException by [@Talha-74](https://github.com/Talha-74) in https://github.com/laravel/framework/pull/59930
* [13.x] Add Worker Pausing/Resuming events by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59895
* [13.x] Allow PHPStan to infer the pivot type when passing the pivot model directly by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/59959
* [13.x] Document missing $health param on ApplicationBuilder::withRouting by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59968
* [13.x] Correct Log\Context\Repository::handleUnserializeExceptionsUsing [@return](https://github.com/return) to $this by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59965
* [13.x] Correct Attribute caching toggles [@return](https://github.com/return) to $this by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59962
* [13.x] Correct Factory::configure [@return](https://github.com/return) to $this by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59963
* [13.x] Correct Translator::handleMissingKeysUsing [@return](https://github.com/return) to $this by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59964
* [13.x] Correct Password::min [@return](https://github.com/return) to static by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59967
* [13.x] Mark processIndexes type field nullable in [@return](https://github.com/return) shape by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59961
* Add `assertSessionMissingInput` by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/59970
* [13.x] Mark generation type field nullable in processColumns [@return](https://github.com/return) shape by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59960
* [13.x] Allow custom on delete/update by [@JurianArie](https://github.com/JurianArie) in https://github.com/laravel/framework/pull/59986
* Allow mail default driver to accept enums by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/59973
* [13.x] LocalScope private recursion  by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59979
* [13.x] Add an environment filter to the `schedule:list` command by [@m-fi](https://github.com/m-fi) in https://github.com/laravel/framework/pull/59993
* [13.x] Add generic result type to collection min/max methods by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59991
* [13.x] Drop 12.x release notes and update heading by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59987
* [13.x] Add enum support to QueueFake assertPushedOn method by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/59990
* [13.x] Improvements to collection sort docblocks by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59988
* [13.x] Add all* queue inspection methods by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59997
* [13.x] Add support for `SortDirection` enum to query builder classes by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59865

## [v13.7.0](https://github.com/laravel/framework/compare/v13.6.0...v13.7.0) - 2026-04-28

* [13.x] Apply rector fixes by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59787
* Support enum in LazyCollection -> keyBy() by [@Back1ng](https://github.com/Back1ng) in https://github.com/laravel/framework/pull/59809
* [13.x] Add enum support to ConcurrencyManager driver method by [@maherelgamil](https://github.com/maherelgamil) in https://github.com/laravel/framework/pull/59801
* [13.x] Allow arrays for assertSoftDeleted & assertNotSoftDeleted by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59796
* [13.x] Extract exception context in `JsonFormatter` when `ExceptionHandler` is not bound by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59799
* [13.x] Add isLocked to the Lock class by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59791
* Fix route registration for domain-scoped routes by [@Bottelet](https://github.com/Bottelet) in https://github.com/laravel/framework/pull/59793
* [13.x] Mark `Scope@apply` builder parameter as having covariant template by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59790
* [13.x] Allowing `DebounceFor` attribute to be inherited by [@TWithers](https://github.com/TWithers) in https://github.com/laravel/framework/pull/59795
* [13.x] Fix PendingDispatch resolving Cache for every dispatched job by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59821
* [13.x] Add bulk JSON path assertions to TestResponse by [@cyrodjohn](https://github.com/cyrodjohn) in https://github.com/laravel/framework/pull/59829
* [13.x] Fix false positives in LazyCollection::has() for duplicate keys by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/59832
* [13.x] Add UnitEnum type support for $limiterName on RateLimitedWithRedis by [@trippo](https://github.com/trippo) in https://github.com/laravel/framework/pull/59841
* [13.x] Allow jobs to react to worker signals by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59833
* [13.x] Honor empty JSON:API sparse fieldsets by [@prateekbhujel](https://github.com/prateekbhujel) in https://github.com/laravel/framework/pull/59813
* [13.x] Fix flaky DynamoBatchTest timing assertions by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59844
* [13.x] Memoize credentials in SqsConnector by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/59866
* [13.x] Disable pausing on managed queue workers by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/59870
* [13.x] Fix getMigrationBatches return type annotation by [@mahfuz-rahman007](https://github.com/mahfuz-rahman007) in https://github.com/laravel/framework/pull/59876
* [13.x] Fix PHPDoc typo in MigrationRepositoryInterface by [@mahfuz-rahman007](https://github.com/mahfuz-rahman007) in https://github.com/laravel/framework/pull/59875
* [13.x] Add UnitEnum support to Cache Repository touch method by [@shane-zeng](https://github.com/shane-zeng) in https://github.com/laravel/framework/pull/59864
* [13.x] Prevent array query params from bypassing signed URL validation by [@maherelgamil](https://github.com/maherelgamil) in https://github.com/laravel/framework/pull/59860
* [13.x] Add enum support to setDefaultDriver in QueueManager, LogManager, and SessionManager by [@maherelgamil](https://github.com/maherelgamil) in https://github.com/laravel/framework/pull/59861
* [13.x] Add enum support to RedisManager purge method by [@genius-asif-hub](https://github.com/genius-asif-hub) in https://github.com/laravel/framework/pull/59857
* [13.x] Fix factory hasAttached method pivot JSON attribute handling by [@rmd974](https://github.com/rmd974) in https://github.com/laravel/framework/pull/59856
* [13.x] Implement CanFlushLocks on NullStore and MemoizedStore by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59850
* [13.x] Introduce WorkerInterrupted event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59848
* [13.x] Fix MigrationRepositoryInterface return type docblocks (object vs array) by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59887
* int argument for Collection::sortBy() by [@lorenzolosa](https://github.com/lorenzolosa) in https://github.com/laravel/framework/pull/59894
* [13.x] Add detailed [@return](https://github.com/return) shape to Schema\Builder::getForeignKeys by [@maherelgamil](https://github.com/maherelgamil) in https://github.com/laravel/framework/pull/59903
* [13.x] Fix EloquentModelDecimalCastingTest assertion across brick/math versions by [@maherelgamil](https://github.com/maherelgamil) in https://github.com/laravel/framework/pull/59904
* [13.x] Correct Lock getCurrentOwner [@return](https://github.com/return) type to string|null by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59890
* [13.x] Correct Batch fresh and add [@return](https://github.com/return) to self|null by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59891
* [13.x] Align Mailable::cc [@return](https://github.com/return) with sibling fluent methods by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59892
* [13.x] Add support for `SortDirection` enum to collections and Arr by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59859
* Add [@fonts](https://github.com/fonts) Blade directive and Vite font optimization runtime by [@WendellAdriel](https://github.com/WendellAdriel) in https://github.com/laravel/framework/pull/59584
* [13.x] Refactor: add `match` by [@alipowerful7](https://github.com/alipowerful7) in https://github.com/laravel/framework/pull/59914
* [13.x] Refactor: remove unnecessary call function by [@alipowerful7](https://github.com/alipowerful7) in https://github.com/laravel/framework/pull/59915
* [13.x] Refactor: improve tests by [@alipowerful7](https://github.com/alipowerful7) in https://github.com/laravel/framework/pull/59912
* Align Enumerable all, times and range [@return](https://github.com/return) with implementations by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59911
* Align Enumerable search and flatten [@return](https://github.com/return) with implementations by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59910
* Specify Translation Loader namespaces shape by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59913
* Fix duplicate type key in getTypes/processTypes return shape by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59909
* int argument for sortByDesc and Enumerable sort methods by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59907
* Match processForeignKeys return shape to Builder::getForeignKeys by [@mosabbirrakib](https://github.com/mosabbirrakib) in https://github.com/laravel/framework/pull/59908

## [v13.6.0](https://github.com/laravel/framework/compare/v13.5.0...v13.6.0) - 2026-04-21

* [13.x] Use `version_compare` function by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59687
* [13.x] Flip misordered assertions arguments by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59691
* [13.x] Remove unused variable in `catch()` by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59689
* [13.x] Fix number abbreviation rollover between unit tiers by [@Button99](https://github.com/Button99) in https://github.com/laravel/framework/pull/59692
* [13.x ]Use Null and Isset coalescing when possible by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59690
* [13.x] Change `count` array comparison to empty array comparison to improve performance by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59688
* [13.x] testsuite by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59702
* [13.x] Enforce static calls by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59704
* [13.x] Allow Table Attribute on child to override parent by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59701
* [13.x] Return null from Cursor::fromEncoded for malformed payloads by [@bipinks](https://github.com/bipinks) in https://github.com/laravel/framework/pull/59699
* [13.x] Port forward rate limiter fix by [@paulandroshchuk](https://github.com/paulandroshchuk) in https://github.com/laravel/framework/pull/59706
* [13.x] Add debounceable queued jobs by [@matthewnessworthy](https://github.com/matthewnessworthy) in https://github.com/laravel/framework/pull/59507
* [13.x] Support JSON responses for the built-in health route by [@WendellAdriel](https://github.com/WendellAdriel) in https://github.com/laravel/framework/pull/59710
* [13.x] Ensure Queue::route string defaults to queue only by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59711
* [13.x] Fix failOnUnknownFields query parameter handling by [@cyrodjohn](https://github.com/cyrodjohn) in https://github.com/laravel/framework/pull/59728
* [13.x] Fix flaky QueueWorkerTest by freezing time before computing retryUntil by [@bipinks](https://github.com/bipinks) in https://github.com/laravel/framework/pull/59727
* [13.x]  Allow array of pivot arrays to be passed to hasAttached by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59723
* [13.x] Fix TypeError in digits_between validation rule on non-string values by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59717
* [13.x] Add enum support to PasswordBrokerManager by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59714
* [13.x] Add enum support to BroadcastManager by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59713
* Change attempts column type from tiny to small integer by [@ju-gow](https://github.com/ju-gow) in https://github.com/laravel/framework/pull/59718
* [13.x] Get rid of useless Mockery::close by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59730
* [13.x] Fix Vite CSS not loaded from nested chunk imports by [@karim1999](https://github.com/karim1999) in https://github.com/laravel/framework/pull/59662
* [13.x] Support named credential providers for SQS queue connections by [@kieranbrown](https://github.com/kieranbrown) in https://github.com/laravel/framework/pull/59733
* [13.x] Enforce stricter assertions by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59749
* [13.x] Cast to string before preg_match in decimal, max_digits, and min_digits rules by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59739
* [13.x] Ignore PHPUnit security advisory GHSA-qrr6-mg7r-m243 by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59761
* [13.x] Allow assertDatabase has & missing to accept arrays by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59752
* [13.x ] Normalize Carbon by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59750
* [13.x] Implement CanFlushLocks on FailoverStore by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59738
* [13.x] Validate MAC across all decryption keys by [@ma32kc](https://github.com/ma32kc) in https://github.com/laravel/framework/pull/59742
* [13.x] Use generic TModel in additional places in Factory class by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59780
* [13.x] Ensure assertModelMissing and assertModelExists dont silently pass by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59772
* [13.x] Introduce `JsonFormatter` by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59756
* [13.x] Add prefersJsonResponses() to the application builder by [@WendellAdriel](https://github.com/WendellAdriel) in https://github.com/laravel/framework/pull/59753
* [13.x] Add support for Cloudflare Email Service by [@dwightwatson](https://github.com/dwightwatson) in https://github.com/laravel/framework/pull/59735
* [13.x] Add enum support to NotificationChannelManager channel and driver methods by [@yousefkadah](https://github.com/yousefkadah) in https://github.com/laravel/framework/pull/59783

## [v13.5.0](https://github.com/laravel/framework/compare/v13.4.0...v13.5.0) - 2026-04-14

* [13.x] Support #[Delay] attribute on queued mailables by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59580
* [13.x] Added inheritance support for Controller Middleware attributes. by [@niduranga](https://github.com/niduranga) in https://github.com/laravel/framework/pull/59597
* [13.x] Normalize phpredis SSL context for single and cluster connections   by [@timmylindh](https://github.com/timmylindh) in https://github.com/laravel/framework/pull/59569
* [13.x] Memoize the result of `TestCase@withoutBootingFramework()` by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59610
* [13.x] Add missing [@throws](https://github.com/throws) and docblocks for concurrency and model in… by [@scabarcas17](https://github.com/scabarcas17) in https://github.com/laravel/framework/pull/59602
* [13.x] Fix that retries of `ShouldBeUniqueUntilProcessing` jobs are force-releasing locks they don't own by [@kohlerdominik](https://github.com/kohlerdominik) in https://github.com/laravel/framework/pull/59567
* [13.x] Add first-class Redis Cluster support for Queue and ConcurrencyLimiter by [@timmylindh](https://github.com/timmylindh) in https://github.com/laravel/framework/pull/59533
* [13.x] chore: Update PHP version from 8.2 to 8.3 in `bin/test.sh` script by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/59605
* [13.x] Fix RedisQueueTest by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59613
* [13.x] Add enum support to CacheManager store and driver methods by [@yousefkadah](https://github.com/yousefkadah) in https://github.com/laravel/framework/pull/59637
* [13.x] Fix redirectUsersTo() overwriting redirectGuestsTo() callback by [@timmylindh](https://github.com/timmylindh) in https://github.com/laravel/framework/pull/59633
* [13.x] Add ability to detect unserializable values returned from cache by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59630
* [13.x] Fix loose comparison false positive in NotPwnedVerifier with magic hash passwords by [@scabarcas17](https://github.com/scabarcas17) in https://github.com/laravel/framework/pull/59644
* [13.x] Refactor `Skip` middleware by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59651
* [13.x] Resolve stan errors on MySqlSchemaState by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59652
* [13.x] Allow closure values in updateOrCreate and firstOrNew by [@yousefkadah](https://github.com/yousefkadah) in https://github.com/laravel/framework/pull/59647
* [13.x] Add enum support to MailManager mailer and driver methods by [@yousefkadah](https://github.com/yousefkadah) in https://github.com/laravel/framework/pull/59645
* [13.x] Add enum support to AuthManager guard and shouldUse methods by [@yousefkadah](https://github.com/yousefkadah) in https://github.com/laravel/framework/pull/59646
* [13.x] Add spatie/fork to composer suggestions by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/59660
* [13.x] Add enum support to Manager driver method by [@scabarcas17](https://github.com/scabarcas17) in https://github.com/laravel/framework/pull/59659
* [13.x] Fix custom driver binding bug and improve  by [@ollieread](https://github.com/ollieread) in https://github.com/laravel/framework/pull/59614
* [13.x] Improve PHPDoc for "safe" method with conditional return type by [@leo95batista](https://github.com/leo95batista) in https://github.com/laravel/framework/pull/59684
* [13.x] Bump Retry action in CI by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59681
* [13.x] Move Scope interface [@template](https://github.com/template) from method-level to class-level to fix LSP violation by [@kayw-geek](https://github.com/kayw-geek) in https://github.com/laravel/framework/pull/59675
* [13.x] Combine consecutive `isset` and `unset` by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59685
* [13.x] Changes `strlen` comparison to 0 to direct empty string compare by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59686

## [v13.4.0](https://github.com/laravel/framework/compare/v13.3.0...v13.4.0) - 2026-04-07

* [13.x] Fix missing `Illuminate\Queue\Attributes\Delay` attribute by [@fadez](https://github.com/fadez) in https://github.com/laravel/framework/pull/59504
* [13.x] Fix `$request->interval()` failing with very small float values  by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59502
* [13.x] Add pint.json to export-ignore by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/59497
* [13.x] Add --ignore-scripts to yarn in BroadcastingInstallCommand by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59494
* [13.x] Fix static closure binding in remaining manager classes by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59493
* [13.x] Fix CollectedBy attribute not resolving through abstract parent classes by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59488
* [13.x] Fix: Allow runtime property overrides (onQueue) to take precedence over class attributes by [@niduranga](https://github.com/niduranga) in https://github.com/laravel/framework/pull/59468
* [13.x] Use #[Delay] attribute in Bus Dispatcher by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59514
* [13.x] Use #[Delay] attribute in NotificationSender by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59513
* [13.x] Add `overflow` option to Carbon plus and minus by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59509
* [13.x] Fix: respect null redirect in unauthenticated exception handler by [@timmylindh](https://github.com/timmylindh) in https://github.com/laravel/framework/pull/59505
* [13.x] Fix TypeError in starts_with/ends_with validation rules on non-string values by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59541
* [13.x] allow null to be passed directly to redirectGuestsTo() by [@timmylindh](https://github.com/timmylindh) in https://github.com/laravel/framework/pull/59526
* Revert "[13.x] Remove unnecessary clone in SessionManager to prevent duplicate Redis connections" by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/59542
* [13.x] Fix deprecation warning in Contains and DoesntContain rules when values contain null by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59561
* [13.x] Fix Str::markdown() and Str::inlineMarkdown() crash on null input by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59554
* [13.x] Add queue methods to inspect jobs by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59511
* Feature/form request strict mode by [@NurullahDemirel](https://github.com/NurullahDemirel) in https://github.com/laravel/framework/pull/59430
* Bump vite from 7.3.1 to 7.3.2 in /src/Illuminate/Foundation/resources/exceptions/renderer by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/59571
* [13.x] Fix deprecation warning in In and NotIn rules when values contain null by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59576
* [13.x] Add flushState to FormRequest to reset global strict mode between tests by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59574
* [13.x] Fix `#[WithoutRelations]` queue attribute not being inherited by child classes by [@stevebauman](https://github.com/stevebauman) in https://github.com/laravel/framework/pull/59568

## [v13.3.0](https://github.com/laravel/framework/compare/v13.2.0...v13.3.0) - 2026-04-01

* [13.x] Forward releaseOnTerminationSignals through schedule groups by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59357
* [13.x] Fix sub-minute scheduling skips at minute boundaries by [@JoshSalway](https://github.com/JoshSalway) in https://github.com/laravel/framework/pull/59331
* [13.x] Display memory usage in verbose queue worker output by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59379
* [13.x] Update WithoutOverlapping@shared() for clarity by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59375
* [13.x] Fix dependency injection of faked queueing dispatcher by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/59378
* [13.x] Fix incrementEach/decrementEach to scope to model instance by [@JoshSalway](https://github.com/JoshSalway) in https://github.com/laravel/framework/pull/59376
* [13.x] Add array value types to Support module docblocks by [@Anthony14FR](https://github.com/Anthony14FR) in https://github.com/laravel/framework/pull/59383
* [13.x] Add lost connection to WorkerStopReason by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59370
* [13.x] MariaDbSchemaState uses mysql --version for client detection instead of mariadb --version by [@kylemilloy](https://github.com/kylemilloy) in https://github.com/laravel/framework/pull/59360
* [13.x] Add enum support to QueueManager connection methods by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59389
* [13.x] Setup rector by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59385
* [13.x] Improve `Arr::whereNotNull()` docs by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/59411
* [13.x] Pass request to afterResponse callback by [@bilfeldt](https://github.com/bilfeldt) in https://github.com/laravel/framework/pull/59410
* [13.x] Add isNotEmpty() method to Uri class by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59408
* [13.x] Add missing capitalize parameter to Stringable::initials() by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59407
* [13.x] Fix trait initializer collision with Attribute parsing by [@sadique-cws](https://github.com/sadique-cws) in https://github.com/laravel/framework/pull/59404
* [13.x] Add session to supported drivers comment by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59399
* [13.x] Add `->file()` method to `$request->safe()` by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59396
* [13.x] Add enum support to LogManager channel and driver methods by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59391
* [13.x] Fix MorphTo eager load matching when ownerKey is null and result key is a non-primitive by [@wietsewarendorff](https://github.com/wietsewarendorff) in https://github.com/laravel/framework/pull/59394
* [13.x] Remove unnecessary clone in SessionManager to prevent duplicate Redis connections by [@JoshSalway](https://github.com/JoshSalway) in https://github.com/laravel/framework/pull/59323
* [13.x] Use FQCN for Str in exception renderer blade templates by [@bankorh](https://github.com/bankorh) in https://github.com/laravel/framework/pull/59412
* Allow variadic args for model attributes by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/59421
* [13.x] CollectedBy Attribute should follow inheritence by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59419
* [13.x] Fix deprecation notice in JSON:API resources by [@alihamze](https://github.com/alihamze) in https://github.com/laravel/framework/pull/59418
* [13.x] Add withoutFragment() method to Uri class by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59413
* [13.x] Fix macros with static closures by [@FeBe95](https://github.com/FeBe95) in https://github.com/laravel/framework/pull/59414
* [13.x] Fix sum() docblock to include key parameter in callback signature by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59444
* [13.x] Add assertHasNoAttachments() method to Mailable by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59443
* [13.x] Add a driver method to the MailFake class by [@kevinb1989](https://github.com/kevinb1989) in https://github.com/laravel/framework/pull/59448
* [13.x] Cache getLockForPopping() result in DatabaseQueue by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/59435
* [13.x] prefer `new Collection()` over `collect()` helper by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/59453
* [13.x] remove unnecessary `array_flip()` calls by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/59452
* Make Collection methods compatible with extended subclass constructors by [@ProjektGopher](https://github.com/ProjektGopher) in https://github.com/laravel/framework/pull/59455
* [13.x] `UnitTest` test attribute by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59432
* [13.x] prefer `isset()` over `in_array()` for better performance by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/59457
* [13.x] remove temporary variable by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/59456
* [13.x] Add BatchStarted event  by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59458
* [13.x] Preserve URI fragment when decoding query string by [@Nipun404](https://github.com/Nipun404) in https://github.com/laravel/framework/pull/59481
* fix: allow returning Stringable objects in casts()-method by [@Bloemendaal](https://github.com/Bloemendaal) in https://github.com/laravel/framework/pull/59479
* [13.x] Fix manager breaking when called with static closure by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/59470
* Prevents installed package from executing malicious code via `postinstall` in `install:broadcasting` command by [@duncanmcclean](https://github.com/duncanmcclean) in https://github.com/laravel/framework/pull/59485

## [v13.2.0](https://github.com/laravel/framework/compare/v13.1.1...v13.2.0) - 2026-03-24

* feat(queue): support enums in `#[Queue]` and `#[Connection]` by [@innocenzi](https://github.com/innocenzi) in https://github.com/laravel/framework/pull/59278
* Improve raw SQL binding substitution performance by [@gufoe](https://github.com/gufoe) in https://github.com/laravel/framework/pull/59277
* [13.x] fix: add missing negate for SeeInHtml assertion by [@jesperbeisner](https://github.com/jesperbeisner) in https://github.com/laravel/framework/pull/59303
* [13.x] Allow for passing enums to attributes by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/59297
* [13.x] Add releaseOnSignal param to withoutOverlapping by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59298
* Add symmetrical, expressive attributes by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/59284
* [13.x] Fix LazyPromise::wait() signature compatibility with Guzzle's PromiseInterface by [@shavonn](https://github.com/shavonn) in https://github.com/laravel/framework/pull/59301
* [13.x] `schedule:list` display expression in the correct timezone by [@xiCO2k](https://github.com/xiCO2k) in https://github.com/laravel/framework/pull/59286
* Handle exceptions in eventStream to prevent fatal error by [@WendellAdriel](https://github.com/WendellAdriel) in https://github.com/laravel/framework/pull/59292
* [13.x] Ensure connectUsing works with UnitEnum / FileManager drive docblock by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59306
* [13.x] Include columns and index in UniqueConstraintViolationException by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59299
* [13.x] Add TimedOut worker stop reason by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59310
* Fix Table attribute incrementing not working for Pivot models by [@sadique-cws](https://github.com/sadique-cws) in https://github.com/laravel/framework/pull/59336
* [13.x] Ensure ScopedBy Attribute works with inheritance by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59332
* Modify sum callback to include item key by [@mathieutu](https://github.com/mathieutu) in https://github.com/laravel/framework/pull/59322
* [13.x] Bound error page query listener to prevent memory bloat in Octane by [@JoshSalway](https://github.com/JoshSalway) in https://github.com/laravel/framework/pull/59309
* [13.x] Allow opting out of worker Job exception reporting by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59308
* [13.x] Adds mobile safe-area-inset support to exception renderer by [@dr-codswallop](https://github.com/dr-codswallop) in https://github.com/laravel/framework/pull/59341
* [13.x] Allow passing multiple arrays to has factory method by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59343
* [13.x] Allow Backoff Attribute to be variadic by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59354

## [v13.1.1](https://github.com/laravel/framework/compare/v13.1.0...v13.1.1) - 2026-03-18

* Break queue dependency by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/59275

## [v13.1.0](https://github.com/laravel/framework/compare/v13.0.0...v13.1.0) - 2026-03-18

* [12.x] Correct truncate exceptions at by [@bretto36](https://github.com/bretto36) in https://github.com/laravel/framework/pull/59239
* [13.x] Remove useless \Mockery::close() by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59253
* Fix: Batch::add() wipes queue assignment on first job in array chains by [@ProjektGopher](https://github.com/ProjektGopher) in https://github.com/laravel/framework/pull/59233
* Improvements for asserting HTML in text by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/framework/pull/59161
* [13.x] Use Carbon::now() instead of now() helper by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/59252
* [13.x] Fix null broadcaster deprecation warning in PHP 8.5 by [@mortenscheel](https://github.com/mortenscheel) in https://github.com/laravel/framework/pull/59269
* [12.x] Fix float pluralization in trans_choice() by [@JulianGlueck](https://github.com/JulianGlueck) in https://github.com/laravel/framework/pull/59268
* [12.x] Fix tests on PHP 8.5 by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59251
* [13.x] Add toString to Uri by [@dwightwatson](https://github.com/dwightwatson) in https://github.com/laravel/framework/pull/59259

## [v13.0.0](https://github.com/laravel/framework/compare/v12.54.1...v13.0.0) - 2026-03-17

* Revert "[12.x] Query builder PDO fetch modes" by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/54709
* [13.x] Prepare branch alias for Laravel 13 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/54701
* [12.x] Query builder PDO fetch modes + columns fix by [@bert-w](https://github.com/bert-w) in https://github.com/laravel/framework/pull/54734
* [13.x] Fix Tests/CI environments by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/54760
* [13.x] Requires PHP 8.3 as minimum version by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/54763
* [13.x] Add missing parameters to `Response` methods `throw()` and `throwIf()` by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/54798
* [13.x] Fix scope removal in nested where conditions by [@willrowe](https://github.com/willrowe) in https://github.com/laravel/framework/pull/54816
* [13.x] Remove function existence checks by [@xurshudyan](https://github.com/xurshudyan) in https://github.com/laravel/framework/pull/54876
* [13.x] Removed unneeded default argument by [@AndrewMast](https://github.com/AndrewMast) in https://github.com/laravel/framework/pull/54900
* [13.x] Fix unresolved merge conflict in Concurrency composer.json by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/55233
* [13.x] Fixes merge conflict by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/55294
* [13.x] Error exit code for clear command by [@mbardelmeijer](https://github.com/mbardelmeijer) in https://github.com/laravel/framework/pull/55355
* [13.x] Add #[\Override] to the BatchFake class methods by [@imanghafoori1](https://github.com/imanghafoori1) in https://github.com/laravel/framework/pull/55358
* [13.x] PDO Fetch modes by [@bert-w](https://github.com/bert-w) in https://github.com/laravel/framework/pull/55394
* Allow Listeners to dynamically specify deleteWhenMissingModels by [@L3o-pold](https://github.com/L3o-pold) in https://github.com/laravel/framework/pull/55508
* [13.x] Do not allow new model instances to be created during boot by [@willrowe](https://github.com/willrowe) in https://github.com/laravel/framework/pull/55685
* Fix typo in `Blueprint`: `datetime` => `dateTime` by [@TheJoeSchr](https://github.com/TheJoeSchr) in https://github.com/laravel/framework/pull/55859
* Feature: add support straight join in mysql by [@jferdi24](https://github.com/jferdi24) in https://github.com/laravel/framework/pull/55786
* [13.x] Register subdomain routes before routes that are not linked to a domain by [@gdebrauwer](https://github.com/gdebrauwer) in https://github.com/laravel/framework/pull/55921
* [13.x] Supports Symfony 7.4 & 8.0 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/56029
* [13.x] Change to hyphenate prefixes by [@u01jmg3](https://github.com/u01jmg3) in https://github.com/laravel/framework/pull/56172
* [13.x] Use exception object in JobAttempted event by [@bert-w](https://github.com/bert-w) in https://github.com/laravel/framework/pull/56148
* [13.x] remove superfluous element by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/56303
* Add eventStream signature to ResponseFactory contract by [@csfh](https://github.com/csfh) in https://github.com/laravel/framework/pull/56306
* fix: align ResponseFactory::eventStream signature with interface by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/56484
* [13.x] `Cache::touch()` & `Store::touch()` for TTL Extension by [@yitzwillroth](https://github.com/yitzwillroth) in https://github.com/laravel/framework/pull/55954
* [13.x] Make QueueBusy event consistent with other queue events by [@AhmedAlaa4611](https://github.com/AhmedAlaa4611) in https://github.com/laravel/framework/pull/56673
* [13.x] use clearer pagination view names by [@browner12](https://github.com/browner12) in https://github.com/laravel/framework/pull/56307
* [13.x] Update `countBy` docblock in `Enumerable` interface to allow for enum callback by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/56897
* [13.x] Generate plural morph pivot table name by [@willrowe](https://github.com/willrowe) in https://github.com/laravel/framework/pull/56832
* [13.x] Resolve Symfony Console `add()` method deprecation by [@KIKOmanasijev](https://github.com/KIKOmanasijev) in https://github.com/laravel/framework/pull/56488
* [13.x] Add command method to contract by [@rodrigopedra](https://github.com/rodrigopedra) in https://github.com/laravel/framework/pull/56978
* Refactor: replace strpos check with str_contains for clarity by [@arshidkv12](https://github.com/arshidkv12) in https://github.com/laravel/framework/pull/57042
* Remove unnecessary parameters by [@arshidkv12](https://github.com/arshidkv12) in https://github.com/laravel/framework/pull/57047
* [README.md] change laravel bootcamp to laravel learn by [@MoZayedSaeid](https://github.com/MoZayedSaeid) in https://github.com/laravel/framework/pull/57176
* [13.x] Resolve issues with tests by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/57258
* [13.x] Bind manager instances to custom driver closures by [@daniser](https://github.com/daniser) in https://github.com/laravel/framework/pull/57173
* [13.x] Compile full DELETE with JOIN including ORDER BY and LIMIT in MySQL grammar by [@tegos](https://github.com/tegos) in https://github.com/laravel/framework/pull/57196
* [13.x] Flush `Str` factories when tearing down test case by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/57296
* [13.x] Update reset password notification subject by [@ganyicz](https://github.com/ganyicz) in https://github.com/laravel/framework/pull/57882
* [13.x] Update verification email subject capitalization by [@ganyicz](https://github.com/ganyicz) in https://github.com/laravel/framework/pull/57884
* [13.x] Simplify preg_replace_array callback by removing unnecessary foreach loop by [@sumaiazaman](https://github.com/sumaiazaman) in https://github.com/laravel/framework/pull/57924
* [13.x] Fix changes from Laravel 12 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/57919
* [13.x] Default `PendingRequest@pool()` to use 2 for concurrency by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/57972
* [13.x] Copy `Symfony\Component\HttpFoundation\Request::get()` functionality to avoid breaking changes. by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/58081
* [13.x] Defer registering schedule registered using  `ApplicationBuilder::withScheduling()` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/58160
* [13.x] Return data object from `ModelInspector` to make `show:model` more flexible by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/58230
* [13.x] Add ability to default queue by class type by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58094
* [13.x] Add reason to WorkerStopping event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58341
* [13.x] Add starting to Monitor Contract by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58399
* [13.x] add dispatchAfterResponse to the Dispatcher Contract by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58428
* [13.x] Add origin verification to request forgery protection by [@benbjurstrom](https://github.com/benbjurstrom) in https://github.com/laravel/framework/pull/58400
* [13.x] Improve `Enumerable` interface docblock types by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/58181
* Add missing chain method to interface by [@Jeroen-G](https://github.com/Jeroen-G) in https://github.com/laravel/framework/pull/58429
* [13.x] Use unescaped unicode in `Js` support class by default by [@jnoordsij](https://github.com/jnoordsij) in https://github.com/laravel/framework/pull/58471
* [13.x] Add enum types to repository contract / allow enums for tagged caches by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58481
* [13.x] Restore eager-loaded relations when deserializing collections by [@dxnter](https://github.com/dxnter) in https://github.com/laravel/framework/pull/58477
* [13.x] Bump minimum PHPUnit by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/58537
* [13.x] Respect default value for class dependencies in BoundMethod::call by [@comhon-project](https://github.com/comhon-project) in https://github.com/laravel/framework/pull/58553
* [13.x] Bump minimum `symfony/process` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/58548
* [13.x] Fix `illuminate/json-schema` dependencies by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/58612
* [13.x] Add `hasSole` and `hasMany` to the `Enumerable` interface by [@JosephSilber](https://github.com/JosephSilber) in https://github.com/laravel/framework/pull/58610
* [13.x] Ensure bootstrap withMiddleware works for the DownCommand by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58571
* [13.x] Remove override attribute on removed method by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/58628
* [13.x] Ensures compatibility with `symfony/console` 8 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/58629
* [13.x] Add `cc` to Mailer contract by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58667
* Fix ThrottleRequests over-throttling with multiple distinct rate limit keys (#54386) by [@HeathNaylor](https://github.com/HeathNaylor) in https://github.com/laravel/framework/pull/58707
* [13.x] Add `markEmailAsUnverified` to `MustVerifyEmail` interface by [@amirhshokri](https://github.com/amirhshokri) in https://github.com/laravel/framework/pull/58701
* [13.x] Adds previous exceptions in exception view by [@DarkGhostHunter](https://github.com/DarkGhostHunter) in https://github.com/laravel/framework/pull/58680
* Attributes by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/58578
* [13.x] Accept CarbonInterval for PendingProcess timeouts by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/58842
* [13.x] Add Setup/TearDown trait attributes by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58685
* [13.x] Allow aliases to be set in Signature Attribute (#58853) by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58874
* [13.x] Adds PHPUnit 13 support by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/framework/pull/58890
* [13.x] Display route binding fields in `route:list` output by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58889
* [13.x] feat: respect `DeleteWhenMissingModels` attribute on queued notifications by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/58908
* [13.x] Resolve DeleteNotificationWhenMissingModelTest  by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58919
* [13.x] add missing methods to Queue interface by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/58914
* [13.x] chore: define closure type on Middleware by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/58929
* [13.x] Ensure SyncQueue JobAttempted gets the actual exception by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58954
* [13.x] Throw exception when served disks share the same URI by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58960
* [13.x] withoutOverlapping docblock by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/58973
* [13.x] Fix `composer.json` by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/58975
* [13.x] Update the dependencies version by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/58995
* [13.x] Normalize composer.json by [@lucasmichot](https://github.com/lucasmichot) in https://github.com/laravel/framework/pull/58996
* [13.x] Add `flushLocks()` support to Cache stores by [@amirhshokri](https://github.com/amirhshokri) in https://github.com/laravel/framework/pull/58907
* [13.x] Add cache `flushLocks()` events by [@amirhshokri](https://github.com/amirhshokri) in https://github.com/laravel/framework/pull/59006
* [13.x] Refactor parameter names that are implemented from the interface by [@mrvipchien](https://github.com/mrvipchien) in https://github.com/laravel/framework/pull/59015
* [13.x] Add missing [@throws](https://github.com/throws) into docblock for various methods by [@mrvipchien](https://github.com/mrvipchien) in https://github.com/laravel/framework/pull/59016
* Add insertOrIgnoreReturning method by [@antonkomarev](https://github.com/antonkomarev) in https://github.com/laravel/framework/pull/59025
* Add corner case tests for insertOrIgnoreReturning by [@antonkomarev](https://github.com/antonkomarev) in https://github.com/laravel/framework/pull/59028
* Extra validation on query builder upsert by [@antonkomarev](https://github.com/antonkomarev) in https://github.com/laravel/framework/pull/59029
* [13.x] Add ErrorBag attribute support for FormRequest by [@Tresor-Kasenda](https://github.com/Tresor-Kasenda) in https://github.com/laravel/framework/pull/59033
* [13.x] Add controller middleware attribute by [@JurianArie](https://github.com/JurianArie) in https://github.com/laravel/framework/pull/59030
* [13.x] Add Authorize controller middleware attribute by [@JurianArie](https://github.com/JurianArie) in https://github.com/laravel/framework/pull/59048
* [13.x] Fix `symfony/translation` deps by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/59054
* [13.x] Remove supports for `laravel/serializable-closure` v1 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/59053
* Add saveOrIgnore Eloquent Model method for conflict-safe inserts by [@antonkomarev](https://github.com/antonkomarev) in https://github.com/laravel/framework/pull/59026
* [13.x] Add support for named arguments in event dispatching and broadcasting by [@ph7jack](https://github.com/ph7jack) in https://github.com/laravel/framework/pull/59075
* [13.x] Supports `pda/pheanstalk` 8.0+ and remove 5.x by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/59072
* [13.x] Bump dependencies by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/framework/pull/59069
* [13.x] Add ability to set channel name via Log contextual attribute by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59101
* [13.x] Ensure insertOrIgnoreReturning only marks records as modified when rows are inserted by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59083
* [13.x] Clean up ModelInfo by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59080
* [13.x] Clean up JsonApi by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59079
* [13.x] Indicate that raw queries should be literal strings by [@axlon](https://github.com/axlon) in https://github.com/laravel/framework/pull/59081
* [13.x] Update brick/math constraint and rounding mode constant by [@balu-lt](https://github.com/balu-lt) in https://github.com/laravel/framework/pull/59107
* [13.x] fix: MorphToMany morphClass type by [@calebdw](https://github.com/calebdw) in https://github.com/laravel/framework/pull/59110
* [13.x] Rename Middleware attribute parameter from $value to $middleware  by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59133
* [13.x] fix: QueueRoutes docblocks for getRoute and $routes property  by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59119
* [13.x] fix: DoesntContain docblock typo by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59117
* [13.x] BusFake assertNothingDispatched should check all dispatches by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59118
* [13.x] fix: Align JsonApiResource flushState maxRelationshipDepth with trait default  by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59116
* [13.x] Make Cache touch() TTL required and remove redundant value fetching  by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59121
* [13.x] Fix previousPath() for external referrers by [@faytekin](https://github.com/faytekin) in https://github.com/laravel/framework/pull/59159
* Add depth parameter to Arr::dot() by [@faytekin](https://github.com/faytekin) in https://github.com/laravel/framework/pull/59150
* [13.x] Drop method_exists checks in MonitorCommand   by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59151
* [12.x] Add strict integer validation to Numeric validation rule by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/59156
* [12.x] Add *OrFail transaction methods to `BelongsToMany` by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59153
* [13.x] Add Exception to BatchCanceled event by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59163
* [13.x] Add support for `brick/math` 0.16 by [@balu-lt](https://github.com/balu-lt) in https://github.com/laravel/framework/pull/59165
* Bump tar from 7.5.9 to 7.5.11 in /src/Illuminate/Foundation/resources/exceptions/renderer by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/framework/pull/59164
* [12.x] Add missing *OrFail transaction methods to BelongsToMany by [@erhanurgun](https://github.com/erhanurgun) in https://github.com/laravel/framework/pull/59168
* [12.x] Add inOrderOf() method to query builder by [@faytekin](https://github.com/faytekin) in https://github.com/laravel/framework/pull/59162
* [12.x] Add tcp_keepalive option to PhpRedis connector by [@heikokrebs](https://github.com/heikokrebs) in https://github.com/laravel/framework/pull/59158
* [13.x] Add schedule:pause / resume command by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59169
* [12.x] un`tap` PendingRequest by [@cosmastech](https://github.com/cosmastech) in https://github.com/laravel/framework/pull/59188
* [12.x] Fix float to int deprecation in trans_choice() for certain locales by [@hamedelasma](https://github.com/hamedelasma) in https://github.com/laravel/framework/pull/59174
* [12.x] Allow `touch()` to accept multiple columns by [@devajmeireles](https://github.com/devajmeireles) in https://github.com/laravel/framework/pull/59175
* Revert "Add composite index to jobs table migration for improved queue polling" by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/framework/pull/59202
* [12.x] Add fluent string validation rule builder by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59201
* [13.x] Add schedule resume and pause events by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59172
* [13.x] insertOrIgnoreReturning with multiple unique keys by [@tpetry](https://github.com/tpetry) in https://github.com/laravel/framework/pull/59187
* Update `Command::withProgressBar` phpdoc to account for arrow functions and non-void return types by [@billypoke](https://github.com/billypoke) in https://github.com/laravel/framework/pull/58766
* [12.x] Lazily evaluate value for constraints in `HasOneOrManyThrough` by [@Jacobs63](https://github.com/Jacobs63) in https://github.com/laravel/framework/pull/59231
* Add string helper to get initials from a string by [@denjaland](https://github.com/denjaland) in https://github.com/laravel/framework/pull/59230
* fix:  Strip gzip-compressed output from concurrent process response by [@NikhiltGhalme](https://github.com/NikhiltGhalme) in https://github.com/laravel/framework/pull/59224
* [12.x] Fix failing tests introduced by #59201 by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59207
* [12.x] Avoid redundant `Util::getParameterClassName()` call in container resolution by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59220
* [12.x] Add missing conditional validation rule builders by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59209
* [12.x] Skip placeholder replacements when message does not contain them by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59211
* [12.x] Use `array_push` with spread operator in `MessageBag::all()` by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59217
* [12.x] Cache Route instances in CompiledRouteCollection::getByName() by [@SanderMuller](https://github.com/SanderMuller) in https://github.com/laravel/framework/pull/59221
* [13.x] Add additional Artisan attributes for usage, help and hidden by [@ziadoz](https://github.com/ziadoz) in https://github.com/laravel/framework/pull/59204
* [12.x] Accept CarbonInterval for retry sleep duration by [@riesjart](https://github.com/riesjart) in https://github.com/laravel/framework/pull/59232
* [12.x] Fix failing phpstan by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/59245
* [12.x] Update comments for PlanetScale MySQL and PostgreSQL by [@GrahamCampbell](https://github.com/GrahamCampbell) in https://github.com/laravel/framework/pull/59244
* [12.x] Use big integers for database cache expiration column by [@tanerkay](https://github.com/tanerkay) in https://github.com/laravel/framework/pull/59243
* [13.x] Allow brick/math ^0.17 by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59249
* [12.x] Display file path and line number for closure routes in `route:list` by [@devajmeireles](https://github.com/devajmeireles) in https://github.com/laravel/framework/pull/59237
* [12.x] Add wantsMarkdown() and acceptsMarkdown() request methods by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/framework/pull/59238
* [13.x] Ensure RequiredUnless handles null by [@jackbayliss](https://github.com/jackbayliss) in https://github.com/laravel/framework/pull/59235
