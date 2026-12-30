import { Link, router } from '@inertiajs/react';
import { Package, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Button, Empty, Layout, Pagination, Panel, type Option, type Paginator } from '../components/common';
import '../../css/master-data.css';

type Material = { id: number; code: string; name: string; description?: string | null; unit: string; max_quantity?: number | null; image_url?: string | null; category: Option };
type Props = { materials: Paginator<Material>; categories: Option[]; filters: { search: string; category_id?: number | null } };

export default function Catalogue({ materials, categories, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [category, setCategory] = useState(filters.category_id?.toString() ?? '');

    return <Layout title="Material catalogue" subtitle="Active items can be requested through HR. Listing an item does not guarantee availability.">
        <Panel><form className="toolbar" onSubmit={(event) => { event.preventDefault(); router.get('/catalogue', { search: search.trim() || undefined, category_id: category || undefined }, { preserveState: true }); }}>
            <label className="sr-only" htmlFor="catalogue-search">Material name or code</label>
            <input id="catalogue-search" value={search} maxLength={100} placeholder="Search by name or code" onChange={(event) => setSearch(event.target.value)} />
            <label className="sr-only" htmlFor="catalogue-category">Category</label>
            <select id="catalogue-category" value={category} onChange={(event) => setCategory(event.target.value)}><option value="">All categories</option>{categories.map((option) => <option key={option.id} value={option.id}>{option.name}</option>)}</select>
            <Button type="submit" secondary><Search size={16} /> Search</Button>
            {(filters.search || filters.category_id) && <Link href="/catalogue" className="text-link">Clear filters</Link>}
        </form></Panel>
        {materials.data.length === 0 ? <Panel><Empty title="No materials found">Try a different search or category.</Empty></Panel> : <div className="card-grid catalogue-grid">
            {materials.data.map((material) => <article key={material.id} className="material-card">
                <div className="catalogue-image">{material.image_url ? <img src={material.image_url} alt="" loading="lazy" /> : <Package aria-hidden size={27} />}</div>
                <div className="catalogue-content">
                    <small>{material.category.name} · {material.code}</small>
                    <h2>{material.name}</h2>
                    {material.description && <p>{material.description}</p>}
                    <p>Unit: {material.unit}{material.max_quantity && <> · Limit: {material.max_quantity}</>}</p>
                    <Link href={'/requests/create?material_id=' + material.id} className="button button-secondary"><Plus size={15} /> Add to request</Link>
                </div>
            </article>)}
        </div>}
        <Pagination page={materials} />
    </Layout>;
}
