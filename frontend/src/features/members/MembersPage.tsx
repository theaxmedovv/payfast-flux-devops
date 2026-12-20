import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { membersApi } from '../../api/endpoints'
import type { Member } from '../../api/types'
import { MemberStatusBadge } from '../../components/Badge'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { Icon } from '../../components/Icon'
import { Pagination } from '../../components/Pagination'
import { EmptyState, ErrorState, Loading } from '../../components/States'
import { describeError } from '../../lib/errors'
import { usePageParam, usePageTitle } from '../../lib/hooks'
import { MemberFormDialog } from './MemberFormDialog'
import { useMemberActions } from './useMemberActions'

const PAGE_SIZE = 20

export function MembersPage() {
  usePageTitle("A'zolar")

  const [page, setPage] = usePageParam()
  const [editing, setEditing] = useState<Member | 'new' | null>(null)
  const [deleting, setDeleting] = useState<Member | null>(null)

  const { toggleBlock, remove } = useMemberActions(() => setDeleting(null))

  const members = useQuery({
    queryKey: ['members', 'list', { page }],
    queryFn: ({ signal }) => membersApi.list({ page, per_page: PAGE_SIZE }, signal),
    placeholderData: keepPreviousData,
  })

  const rows = members.data?.data ?? []

  return (
    <>
      <div className="page-head">
        <h1>A'zolar</h1>
        <button type="button" className="btn btn-primary" onClick={() => setEditing('new')}>
          <Icon name="plus" size={16} />
          A'zo qo'shish
        </button>
      </div>

      {members.isPending ? (
        <Loading />
      ) : members.isError && !members.data ? (
        <ErrorState error={members.error} onRetry={() => void members.refetch()} />
      ) : rows.length === 0 ? (
        <EmptyState title="Hozircha a'zo yo'q">Birinchi a'zoni "A'zo qo'shish" tugmasi bilan kiriting.</EmptyState>
      ) : (
        <>
          <div className="table-wrap" aria-busy={members.isFetching}>
            <table>
              <caption className="sr-only">A'zolar ro'yxati</caption>
              <thead>
                <tr>
                  <th scope="col">ID</th>
                  <th scope="col">F.I.Sh.</th>
                  <th scope="col">Email</th>
                  <th scope="col">Telefon</th>
                  <th scope="col">Holat</th>
                  <th scope="col">
                    <span className="sr-only">Amallar</span>
                  </th>
                </tr>
              </thead>
              <tbody>
                {rows.map((member) => (
                  <tr key={member.id}>
                    <td className="num">{member.id}</td>
                    <td>
                      <Link to={`/members/${member.id}`}>{member.full_name}</Link>
                    </td>
                    <td>{member.email}</td>
                    <td className="mono">{member.phone ?? ''}</td>
                    <td>
                      <MemberStatusBadge status={member.status} />
                    </td>
                    <td className="actions">
                      <button type="button" className="btn btn-sm" onClick={() => setEditing(member)}>
                        Tahrirlash<span className="sr-only">: {member.full_name}</span>
                      </button>
                      <button
                        type="button"
                        className="btn btn-sm"
                        onClick={() => toggleBlock.mutate(member)}
                        disabled={toggleBlock.isPending && toggleBlock.variables?.id === member.id}
                      >
                        {member.status === 'active' ? 'Bloklash' : 'Faollashtirish'}
                        <span className="sr-only">: {member.full_name}</span>
                      </button>
                      <button
                        type="button"
                        className="btn btn-sm btn-danger-outline"
                        onClick={() => {
                          remove.reset()
                          setDeleting(member)
                        }}
                      >
                        O'chirish<span className="sr-only">: {member.full_name}</span>
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {members.data ? <Pagination meta={members.data.meta} onPageChange={setPage} /> : null}
        </>
      )}

      {editing ? <MemberFormDialog member={editing === 'new' ? null : editing} onClose={() => setEditing(null)} /> : null}

      {deleting ? (
        <ConfirmDialog
          title="A'zoni o'chirish"
          confirmLabel="O'chirish"
          danger
          pending={remove.isPending}
          error={remove.error ? describeError(remove.error) : null}
          onConfirm={() => remove.mutate(deleting)}
          onCancel={() => setDeleting(null)}
        >
          <p>
            <strong>{deleting.full_name}</strong> ({deleting.email}) o'chiriladi. Aktiv berilmasi yoki berilmalar tarixi bor a'zoni o'chirib bo'lmaydi.
          </p>
        </ConfirmDialog>
      ) : null}
    </>
  )
}
