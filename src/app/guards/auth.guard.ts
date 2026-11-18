/* =====================================================================
   FILE: src/app/guards/auth.guard.ts
   WHAT: Lets only signed-in students open a route.
   HOW:  1. Already signed in (signal set)? -> let them in right away.
         2. Otherwise (e.g. after a page reload) ask the server "who am I?"
            using the HttpOnly cookie. Valid -> in. 401 -> /login.
   ===================================================================== */
import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { catchError, map, of } from 'rxjs';
import { AuthService } from '../services/auth.service';

export const authGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  const router = inject(Router);

  if (auth.currentUser()) {
    return true;
  }

  return auth.checkSession().pipe(
    map(() => true),
    catchError(() => of(router.createUrlTree(['/login']))),
  );
};
