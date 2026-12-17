import { createHandler } from '../src/server.js';
import { d1Store } from '../src/store.js';
import { asset } from './assets.generated.js';

export default {
  fetch(request, env) {
    const settings = {...env, ADMIN_SETUP_EMAIL:env.SITES_ADMIN_SETUP_EMAIL, SITE_URL:env.SITE_URL||'https://oltin-bel-resort-uz.sqb-office.chatgpt.site',TRUSTED_IP_HEADER:'CF-Connecting-IP'};
    return createHandler(d1Store(env.DB,env.BUCKET),settings,{asset})(request);
  }
};
