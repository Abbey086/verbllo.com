"use client"

import { useState, useEffect } from "react"
import { supabase } from "@/lib/supabase"
import { useAuth } from "@/hooks/useAuth"
import Navbar from "@/components/layout/navbar"
import Link from "next/link"

interface Profile {
  id: string
  username: string
  full_name: string | null
  bio: string | null
  avatar_url: string | null
  created_at: string
}

interface Story {
  id: string
  title: string
  description: string | null
  genre: string
  status: "draft" | "published" | "completed"
  created_at: string
  view_count: number
  like_count: number
}

export default function ProfilePage({ params }: { params: { username: string } }) {
  const [profile, setProfile] = useState<Profile | null>(null)
  const [stories, setStories] = useState<Story[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState("")
  const [isFollowing, setIsFollowing] = useState(false)
  const [followerCount, setFollowerCount] = useState(0)
  const [followingCount, setFollowingCount] = useState(0)
  const { user } = useAuth()

  useEffect(() => {
    fetchProfile()
  }, [params.username])

  useEffect(() => {
    if (profile && user) {
      checkFollowStatus()
    }
  }, [profile, user])

  const fetchProfile = async () => {
    try {
      // Fetch profile
      const { data: profileData, error: profileError } = await supabase
        .from("profiles")
        .select("*")
        .eq("username", params.username)
        .single()

      if (profileError) throw profileError
      setProfile(profileData)

      // Fetch published stories
      const { data: storiesData, error: storiesError } = await supabase
        .from("stories")
        .select("*")
        .eq("author_id", profileData.id)
        .in("status", ["published", "completed"])
        .order("created_at", { ascending: false })

      if (storiesError) throw storiesError
      setStories(storiesData || [])

      // Fetch follower/following counts
      const [{ count: followers }, { count: following }] = await Promise.all([
        supabase.from("follows").select("*", { count: "exact", head: true }).eq("following_id", profileData.id),
        supabase.from("follows").select("*", { count: "exact", head: true }).eq("follower_id", profileData.id),
      ])

      setFollowerCount(followers || 0)
      setFollowingCount(following || 0)
    } catch (error: any) {
      setError(error.message)
    } finally {
      setLoading(false)
    }
  }

  const checkFollowStatus = async () => {
    if (!user || !profile || user.id === profile.id) return

    try {
      const { data } = await supabase
        .from("follows")
        .select("id")
        .eq("follower_id", user.id)
        .eq("following_id", profile.id)
        .single()

      setIsFollowing(!!data)
    } catch (error) {
      // Ignore error - user is not following
    }
  }

  const toggleFollow = async () => {
    if (!user || !profile) return

    try {
      if (isFollowing) {
        await supabase.from("follows").delete().eq("follower_id", user.id).eq("following_id", profile.id)
        setIsFollowing(false)
        setFollowerCount(followerCount - 1)
      } else {
        await supabase.from("follows").insert({ follower_id: user.id, following_id: profile.id })
        setIsFollowing(true)
        setFollowerCount(followerCount + 1)
      }
    } catch (error) {
      console.error("Error toggling follow:", error)
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen bg-slate-50">
        <Navbar />
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
          <div className="animate-pulse">
            <div className="h-32 bg-gray-200 rounded-lg mb-6"></div>
            <div className="grid md:grid-cols-2 gap-6">
              <div className="h-48 bg-gray-200 rounded-lg"></div>
              <div className="h-48 bg-gray-200 rounded-lg"></div>
            </div>
          </div>
        </div>
      </div>
    )
  }

  if (error || !profile) {
    return (
      <div className="min-h-screen bg-slate-50">
        <Navbar />
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
          <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            {error || "Profile not found"}
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-slate-50">
      <Navbar />

      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* Profile Header */}
        <div className="bg-white rounded-lg shadow-sm border p-8 mb-8">
          <div className="flex items-start justify-between">
            <div className="flex items-center gap-6">
              <div className="w-20 h-20 bg-gray-200 rounded-full flex items-center justify-center">
                {profile.avatar_url ? (
                  <img
                    src={profile.avatar_url || "/placeholder.svg"}
                    alt={profile.username}
                    className="w-20 h-20 rounded-full object-cover"
                  />
                ) : (
                  <span className="text-2xl font-bold text-gray-600">
                    {(profile.full_name || profile.username).charAt(0).toUpperCase()}
                  </span>
                )}
              </div>
              <div>
                <h1 className="text-2xl font-bold text-gray-900">{profile.full_name || profile.username}</h1>
                <p className="text-gray-600">@{profile.username}</p>
                {profile.bio && <p className="text-gray-700 mt-2">{profile.bio}</p>}
                <div className="flex items-center gap-4 mt-3 text-sm text-gray-600">
                  <span>{followerCount} followers</span>
                  <span>{followingCount} following</span>
                  <span>{stories.length} stories</span>
                  <span>Joined {new Date(profile.created_at).toLocaleDateString()}</span>
                </div>
              </div>
            </div>

            {user && user.id !== profile.id && (
              <button
                onClick={toggleFollow}
                className={`px-6 py-2 rounded-lg transition-colors ${
                  isFollowing
                    ? "bg-gray-100 text-gray-700 hover:bg-gray-200"
                    : "bg-blue-600 text-white hover:bg-blue-700"
                }`}
              >
                {isFollowing ? "Following" : "Follow"}
              </button>
            )}
          </div>
        </div>

        {/* Stories */}
        <div className="bg-white rounded-lg shadow-sm border">
          <div className="px-6 py-4 border-b">
            <h2 className="text-xl font-semibold text-gray-900">Published Stories</h2>
          </div>
          <div className="divide-y">
            {stories.length === 0 ? (
              <div className="p-6 text-center">
                <p className="text-gray-500">No published stories yet</p>
              </div>
            ) : (
              stories.map((story) => (
                <Link key={story.id} href={`/story/${story.id}`} className="block p-6 hover:bg-gray-50">
                  <div className="flex justify-between items-start">
                    <div className="flex-1">
                      <h3 className="text-lg font-medium text-gray-900 mb-1 hover:text-blue-600 transition-colors">
                        {story.title}
                      </h3>
                      <p className="text-gray-600 text-sm mb-2">{story.description}</p>
                      <div className="flex items-center gap-4 text-sm text-gray-500">
                        <span>{story.genre}</span>
                        <span className="capitalize">{story.status}</span>
                        <span>{story.view_count} views</span>
                        <span>{story.like_count} likes</span>
                        <span>{new Date(story.created_at).toLocaleDateString()}</span>
                      </div>
                    </div>
                  </div>
                </Link>
              ))
            )}
          </div>
        </div>
      </div>
    </div>
  )
}
