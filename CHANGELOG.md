# Changelog

## 1.0.0 (2026-08-08)


### Features

* **activity:** count reviews and issues per repository ([0cf9357](https://github.com/Guiziweb/traces/commit/0cf9357e1ddc151f42743d346989267428729aaa))
* **activity:** split reviews and issues per category ([39efe23](https://github.com/Guiziweb/traces/commit/39efe23b053df90d76ccc58ac9bc1b662f8ea1d2))
* **config:** declare stack mirrors and categorise every sylius repository ([308d014](https://github.com/Guiziweb/traces/commit/308d014c5c23d7ef8cce181d8ec1dd3f3153752e))
* **config:** introduce an immutable configuration object ([8b4035d](https://github.com/Guiziweb/traces/commit/8b4035d9dc39d86deb0d976e92bafcc3d283b676))
* **config:** read the github organization from the config file ([e47684d](https://github.com/Guiziweb/traces/commit/e47684ddf794a7e2600e9af70a1df2737eadb777))
* **config:** skip mirrored commits without dropping their contributors ([5711444](https://github.com/Guiziweb/traces/commit/571144480ae8237391a3de6cc7758ecab92f4a67))
* **contributors:** extract contributors generation into its own command ([424ccec](https://github.com/Guiziweb/traces/commit/424ccec9c3261f2ec503449d101672b0f0b61174))
* name the organization every generated file describes ([1bb9cd5](https://github.com/Guiziweb/traces/commit/1bb9cd5ed98583b29ee69a62fc098d4706f382fd))
* **repositories:** warn about the repositories left uncategorised ([e107e73](https://github.com/Guiziweb/traces/commit/e107e739dc861026bf025d56fe9a2d23b34db38d))


### Fixes

* **api:** fall back to repository data when a profile is gone ([7e286a3](https://github.com/Guiziweb/traces/commit/7e286a34eb4c03bdaa830cf82f2af43e2a9d9eb5))
* **api:** retry only rate limits and share a single github client ([98876f7](https://github.com/Guiziweb/traces/commit/98876f74c739203788ff713c415291b1f21f1a1b))
* **api:** treat an empty repository as having no contributor ([0931895](https://github.com/Guiziweb/traces/commit/0931895497e69647735a16dd8e974ebab2aae7f3))
* **config:** spell the kept repositories option correctly ([100527e](https://github.com/Guiziweb/traces/commit/100527e05791e3d6c290c3e7f86346a2a101a405))
* **contributors:** stop counting the updatedAt marker as a contributor ([020c9c8](https://github.com/Guiziweb/traces/commit/020c9c8e700081222f65c19c8b9716330adc4821))
* count years in utc rather than in the server timezone ([e16bc76](https://github.com/Guiziweb/traces/commit/e16bc76716b1356df01c66d935ec23772de440a2))
* give the first matching category the priority ([23bae8e](https://github.com/Guiziweb/traces/commit/23bae8e103d33739c63f669560c79856ed044b41))
* guard invalid merge dates, stalled pagination and incomplete connections ([08a8eca](https://github.com/Guiziweb/traces/commit/08a8ecafd7020bce4649e8ac9701653a35c148be))
* **makefile:** pass the config to every command of the pipeline ([0691f25](https://github.com/Guiziweb/traces/commit/0691f2505eb4585ddac5130b8fb9b754153be8c6))
* **model:** normalise merge dates to utc and guard partial nodes ([940c464](https://github.com/Guiziweb/traces/commit/940c4645af724b53bdf53c8ddd168de7fd91178a))
* **phpstan:** guard json_decode against unreadable files ([885c0b0](https://github.com/Guiziweb/traces/commit/885c0b02ca43cf24352f84c1024ed6a2f777b573))
* rank contributors whose login is made of digits only ([70f991e](https://github.com/Guiziweb/traces/commit/70f991e6c34fa981d0b5306325f4f8f0e3700bd3))
* read the github token from the environment as well ([9fb6f03](https://github.com/Guiziweb/traces/commit/9fb6f03e4957f6926b66ba3fd5dc412c1b4f7551))
* refuse a repository list holding anything but names ([f64de11](https://github.com/Guiziweb/traces/commit/f64de11980cef4220150ea6725654193254802cc))
* **security:** use the configured organization in the progress output ([ea2340e](https://github.com/Guiziweb/traces/commit/ea2340ee0f3e4b81a8fc1028e8d92c464a2cf6b0))
* stop the pipeline when github refuses a request ([39c4d54](https://github.com/Guiziweb/traces/commit/39c4d54990c913cc1058eaef1779a6836796e5bf))
* tell a broken json file from one holding the wrong shape ([dff5ac9](https://github.com/Guiziweb/traces/commit/dff5ac9560514d438e6b8e1b40d2db0849224719))


### Performance

* **pullrequests:** write the merged pull requests once instead of once per page ([7f59237](https://github.com/Guiziweb/traces/commit/7f59237d20a778446080c9dcc268fbde7338774d))


### Refactoring

* **aggregator:** extract activity, identity and ranking from top stats ([e1a8954](https://github.com/Guiziweb/traces/commit/e1a8954f7c57c37553a39d76ffb0650003876530))
* **aggregator:** extract contributor statistics into a dedicated aggregator ([c480e64](https://github.com/Guiziweb/traces/commit/c480e6446cf0445a938b1fbdf1e7a3ba5df553b4))
* **aggregator:** extract the security leaderboard builder ([36c2c62](https://github.com/Guiziweb/traces/commit/36c2c62361c7327876c57c62372ee991cab5f599))
* **aggregator:** share the yearly counter between aggregations ([e79facd](https://github.com/Guiziweb/traces/commit/e79facda0f81f44a25a3f58c1ee6272b91cc9909))
* **api:** replace the dotted connection path with an enum ([adee392](https://github.com/Guiziweb/traces/commit/adee39233e3126a1555fbedf6866739db953f712))
* **api:** split github transport from rest endpoints ([12fcadc](https://github.com/Guiziweb/traces/commit/12fcadccb86b24daee1a2dd4a53b1dc6640466f9))
* **command:** inject only what each command uses ([03fde0e](https://github.com/Guiziweb/traces/commit/03fde0e65ebdddc1457fa631e09a552ffeb61959))
* **command:** move shared options and config loading to the parent command ([51536cf](https://github.com/Guiziweb/traces/commit/51536cf45d3e3164b957bb8873deb42fd1e00a61))
* **command:** prepare each command through the initialize hook ([9efa2bc](https://github.com/Guiziweb/traces/commit/9efa2bcde6002963b37789642301520f567a2b5c))
* **command:** write through a single console style ([4af617e](https://github.com/Guiziweb/traces/commit/4af617e6e0a016352650b0c224162f8e2b34e9c0))
* **config:** replace command properties with a configuration object ([ae03471](https://github.com/Guiziweb/traces/commit/ae034710aa1f5d6ea3851bb5c389c14bd14fdd04))
* **console:** move the progress helper out of the command namespace ([1c787b4](https://github.com/Guiziweb/traces/commit/1c787b480b2fcd463e1911d38bab54c8ee46b1b9))
* **contributors:** extract profile mapping and commits aggregation ([e544857](https://github.com/Guiziweb/traces/commit/e544857309a2c8d7e05ab34647261e24ffa3cf1f))
* **di:** wire commands through a dependency injection container ([3b20205](https://github.com/Guiziweb/traces/commit/3b20205d7bb9bbc5201f6cceeb4e31c7a8e1a1ac))
* drop companies leaderboard ([7c40a71](https://github.com/Guiziweb/traces/commit/7c40a7121f68bda6ce9605ca8bba1cb371cb2c38))
* **github:** extract graphql cursor pagination into a paginator ([6ae3466](https://github.com/Guiziweb/traces/commit/6ae3466e9bed4e3da7a65417bed5915e0a53ff4a))
* guarantee the shape of every json file the pipeline reads back ([8eb63fd](https://github.com/Guiziweb/traces/commit/8eb63fd25f4357e3ff88a1b3b7b547bee9b1bcfa))
* load console commands lazily through the symfony command loader ([188f96c](https://github.com/Guiziweb/traces/commit/188f96cc442d110e0c8796356223f7ec7aa23f96))
* map github payloads through dtos instead of mappers ([f2c43d5](https://github.com/Guiziweb/traces/commit/f2c43d568a107ae58fdae6ba16faa0f0853d4f0c))
* model contributors and their categories as dtos ([0f42dc9](https://github.com/Guiziweb/traces/commit/0f42dc9e8439ef94c7c0118e05405646d937e655))
* **model:** map fetched nodes through dedicated mappers ([2744877](https://github.com/Guiziweb/traces/commit/2744877bbdff5bb36406494f3cfde4ee0a6bd290))
* **model:** map stored pull requests through a dedicated mapper ([1a23036](https://github.com/Guiziweb/traces/commit/1a23036f8f12c2915b60e75eaf966818f695a995))
* **newcontributors:** extract newcomers aggregation ([d1a12a8](https://github.com/Guiziweb/traces/commit/d1a12a8459f6dd9908aef0f7e633de2fc4ed87d1))
* **output:** report every command through symfony style ([45ff7bd](https://github.com/Guiziweb/traces/commit/45ff7bde939a762b2153e69b7ac104d9982fdd73))
* **output:** unify fetch progress behind a single progress bar ([4b12cd7](https://github.com/Guiziweb/traces/commit/4b12cd745dbf575db169a8bddf70f4defa09335b))
* **profile:** publish only the fields the website shows ([e4c2224](https://github.com/Guiziweb/traces/commit/e4c2224e836402dc546878994619ac0b9b332b61))
* read stored pull requests, issues and advisories back as dtos ([b78106f](https://github.com/Guiziweb/traces/commit/b78106fc0f204451d79d761256b9911cb3288872))
* register the mappers as services, not the dtos ([467b80b](https://github.com/Guiziweb/traces/commit/467b80bce036912d6178f6d96849d1e45c4aa1e4))
* **storage:** move json reads and writes behind a json store ([a062386](https://github.com/Guiziweb/traces/commit/a062386630c40fc45f14cb9dfec0a47a2888d488))
* **storage:** read and write through the symfony filesystem ([e0c49ab](https://github.com/Guiziweb/traces/commit/e0c49ab6b63dcb2e9d44c0cd2bb03faa16a082a7))
* **storage:** write the generated files to a dedicated directory ([e949cf5](https://github.com/Guiziweb/traces/commit/e949cf54e7b1a7375bc76a0dfb14c20457703e88))
