import AppBar from '@mui/material/AppBar'
import Button from '@mui/material/Button'
import Toolbar from '@mui/material/Toolbar'
import Typography from '@mui/material/Typography'
import { NavLink, Outlet } from 'react-router'

const links = [
  { to: '/manufacturers', label: 'Manufacturers' },
  { to: '/cars', label: 'Cars' },
  { to: '/dealers', label: 'Dealers' },
]

export function Layout() {
  return (
    <div className="app-shell">
      <AppBar position="sticky">
        <Toolbar className="app-shell__toolbar">
          <Typography variant="h6" component="span">
            Cars Shop
          </Typography>
          <nav className="app-shell__nav" aria-label="Main">
            {links.map((link) => (
              <NavLink key={link.to} to={link.to} style={{ textDecoration: 'none', color: 'inherit' }}>
                {({ isActive }) => (
                  <Button
                    color="inherit"
                    component="span"
                    sx={{
                      fontWeight: isActive ? 700 : 400,
                      bgcolor: isActive ? 'rgba(255,255,255,0.18)' : 'transparent',
                    }}
                  >
                    {link.label}
                  </Button>
                )}
              </NavLink>
            ))}
          </nav>
        </Toolbar>
      </AppBar>
      <main className="app-shell__content">
        <Outlet />
      </main>
    </div>
  )
}
