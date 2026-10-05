import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";
import { SiteChrome } from "@/components/layout/SiteChrome";

export default function NotFound() {
  return (
    <SiteChrome>
      <Container className="flex min-h-[80svh] flex-col items-center justify-center pt-24 text-center">
        <p className="font-serif text-8xl font-medium text-gold-gradient">404</p>
        <h1 className="mt-4 font-serif text-4xl font-medium">This place isn&apos;t on the map.</h1>
        <p className="mt-3 text-muted">The page you are looking for has moved or never existed.</p>
        <div className="mt-8 flex gap-3">
          <Button href="/">Back home</Button>
          <Button href="/partners" variant="outline">
            Explore partners
          </Button>
        </div>
      </Container>
    </SiteChrome>
  );
}
