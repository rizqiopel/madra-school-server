import PortalLoginView from '@/components/school/portal-login-view';

type Props = {
    status?: string;
};

export default function Login({ status }: Props) {
    return <PortalLoginView status={status} />;
}
