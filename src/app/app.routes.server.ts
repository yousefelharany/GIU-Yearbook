import { RenderMode, ServerRoute } from '@angular/ssr';

export const serverRoutes: ServerRoute[] = [
  {
    // Pages with a changing :id can't be built ahead of time,
    // so render them when someone asks for them.
    path: 'students/:id',
    renderMode: RenderMode.Server
  },
  {
    // The profile depends on the browser's session cookie and localStorage,
    // so it is rendered in the browser only.
    path: 'profile',
    renderMode: RenderMode.Client
  },
  {
    path: '**',
    renderMode: RenderMode.Prerender
  }
];
